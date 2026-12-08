<?php

/*
|--------------------------------------------------------------------------
| Pharmex Distribution System (Delivor) — Laravel 13 upgrade
| Developed & maintained by: GRK AFRIDI
|--------------------------------------------------------------------------
*/

namespace App\Console\Commands;

use App\Models;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

/**
 * READ-ONLY check of every Eloquent relationship against the live database.
 *
 * For each relation it compares the number of related rows Eloquent returns
 * (eager loaded) with the same link computed by a plain SQL join, and reports
 * orphaned references (child rows pointing at a parent that does not exist).
 * Nothing is written to the database.
 */
// GRK AFRIDI
class VerifyRelationships extends Command
{
    protected $signature = 'delivor:verify-relationships {--sample=200 : Parent rows sampled per relation}';

    protected $description = 'Read-only verification of Eloquent relationships against the existing database';

    /** [model, relation] pairs to verify */
    protected array $relations = [
        [Models\Admin::class, 'added_by'], [Models\Admin::class, 'company'],
        [Models\BookedOrder::class, 'booked_order'], [Models\BookedOrder::class, 'employees'], [Models\BookedOrder::class, 'customers'],
        [Models\BookedOrderDetail::class, 'products'], [Models\BookedOrderDetail::class, 'booked_order'],
        [Models\Companies::class, 'parent'], [Models\Companies::class, 'parentCompany'], [Models\Companies::class, 'Groups'],
        [Models\Companies::class, 'products'], [Models\Companies::class, 'subCompanyProducts'], [Models\Companies::class, 'companyTasks'],
        [Models\CompanyTask::class, 'Company'], [Models\CompanyTask::class, 'task'],
        [Models\CompanyTaskWorkflow::class, 'Company'], [Models\CompanyTaskWorkflow::class, 'taskWorkflow'],
        [Models\Customers::class, 'regions'], [Models\Customers::class, 'town'], [Models\Customers::class, 'user'],
        [Models\Customers::class, 'orders'], [Models\Customers::class, 'orderReturns'], [Models\Customers::class, 'groups'],
        [Models\Employees::class, 'UserDetails'], [Models\Employees::class, 'orders'], [Models\Employees::class, 'tasks'],
        [Models\Employees::class, 'targets'], [Models\Employees::class, 'bookedOrders'],
        [Models\Groups::class, 'Companies'], [Models\Groups::class, 'Customers'],
        [Models\Orders::class, 'order_detail'], [Models\Orders::class, 'Customer'], [Models\Orders::class, 'Employee'],
        [Models\OrdersDetails::class, 'products'], [Models\OrdersDetails::class, 'order'],
        [Models\OrderReturn::class, 'Customer'], [Models\OrderReturn::class, 'order_detail'], [Models\OrderReturn::class, 'liftedBy'],
        [Models\OrderReturnDetails::class, 'products'], [Models\OrderReturnDetails::class, 'orderReturn'],
        [Models\Products::class, 'Companies'], [Models\Products::class, 'company_group'], [Models\Products::class, 'stocks'],
        [Models\Regions::class, 'Tasks'], [Models\Regions::class, 'towns'], [Models\Regions::class, 'customers'], [Models\Regions::class, 'taskWorkflows'],
        [Models\Stock::class, 'product'],
        [Models\Tasks::class, 'Regions'], [Models\Tasks::class, 'Employees'], [Models\Tasks::class, 'company_task'],
        [Models\TaskWorkflow::class, 'Regions'], [Models\TaskWorkflow::class, 'Employees'], [Models\TaskWorkflow::class, 'company_task'],
        [Models\Town::class, 'rout'], [Models\Town::class, 'customers'],
        [Models\Users::class, 'customer'], [Models\Users::class, 'employee'],
        [Models\VendorClaimOrder::class, 'childCompany'], [Models\VendorClaimOrder::class, 'details'],
        [Models\VendorClaimOrderDetails::class, 'childProduct'], [Models\VendorClaimOrderDetails::class, 'vendorClaimOrder'],
    ];

    public function handle(): int
    {
        $sample = (int) $this->option('sample');
        $rows = [];
        $failures = 0;

        foreach ($this->relations as [$class, $name]) {
            /** @var Model $model */
            $model = new $class;
            $relation = $model->{$name}();
            $parents = $class::query()->orderBy($model->getKeyName())->limit($sample)->get();

            if ($parents->isEmpty()) {
                $rows[] = [class_basename($class), $name, class_basename(get_class($relation)), 0, '-', '-', 'no data'];
                continue;
            }

            $parents->load($name);
            $eloquent = $parents->sum(fn ($p) => $p->{$name} instanceof Model ? 1 : ($p->{$name} ? $p->{$name}->count() : 0));
            $sql = $this->sqlCount($relation, $parents);
            $orphans = $this->orphans($relation);

            $ok = $eloquent === $sql;
            $failures += $ok ? 0 : 1;

            $rows[] = [
                class_basename($class), $name, class_basename(get_class($relation)),
                $parents->count(), $eloquent, $sql,
                ($ok ? 'OK' : 'MISMATCH').($orphans ? " · {$orphans} orphan rows" : ''),
            ];
        }

        $this->table(['Model', 'Relation', 'Type', 'Parents', 'Eloquent', 'SQL join', 'Result'], $rows);
        $this->line('Orphan rows = child rows whose reference points to a missing parent (data issue, not a code issue).');

        return $failures ? self::FAILURE : self::SUCCESS;
    }

    /** Same link computed with a raw join (soft-deleted rows excluded like Eloquent does). */
    protected function sqlCount($relation, $parents): int
    {
        $related = $relation->getRelated();
        $deleted = method_exists($related, 'getDeletedAtColumn') ? $related->getQualifiedDeletedAtColumn() : null;

        if ($relation instanceof BelongsToMany) {
            $q = DB::table($relation->getTable())
                ->join($related->getTable(), $related->getQualifiedKeyName(), '=', $relation->getQualifiedRelatedPivotKeyName())
                ->whereIn($relation->getQualifiedForeignPivotKeyName(), $parents->modelKeys());
        } elseif ($relation instanceof BelongsTo) {
            $keys = $parents->pluck($relation->getForeignKeyName())->filter(fn ($v) => $v !== null && $v !== '')->all();
            $q = DB::table($related->getTable())->whereIn($related->getTable().'.'.$relation->getOwnerKeyName(), $keys);
            // one parent per child row: count parents whose key exists
            $existing = $q->when($deleted, fn ($q) => $q->whereNull($deleted))->pluck($relation->getOwnerKeyName())->map(fn ($v) => (string) $v)->flip();

            return $parents->filter(fn ($p) => $existing->has((string) $p->{$relation->getForeignKeyName()}))->count();
        } else { // HasMany / HasOne
            $keys = $parents->pluck($relation->getLocalKeyName())->filter(fn ($v) => $v !== null && $v !== '')->all();
            $q = DB::table($related->getTable())->whereIn($relation->getQualifiedForeignKeyName(), $keys);
            if ($relation instanceof HasOne) {
                return (int) (clone $q)->when($deleted, fn ($q) => $q->whereNull($deleted))->distinct()->count($relation->getQualifiedForeignKeyName());
            }
        }

        return (int) $q->when($deleted, fn ($q) => $q->whereNull($deleted))->count();
    }

    protected function orphans($relation): int
    {
        try {
            if ($relation instanceof BelongsTo) {
                $child = $relation->getParent();
                $fk = $child->getTable().'.'.$relation->getForeignKeyName();
                $owner = $relation->getRelated();

                return (int) DB::table($child->getTable())
                    ->leftJoin($owner->getTable().' as o', 'o.'.$relation->getOwnerKeyName(), '=', $fk)
                    ->whereNotNull($fk)->where($fk, '<>', 0)
                    ->whereNull('o.'.$relation->getOwnerKeyName())
                    ->count();
            }
        } catch (\Throwable $e) {
            return 0;
        }

        return 0;
    }
}
