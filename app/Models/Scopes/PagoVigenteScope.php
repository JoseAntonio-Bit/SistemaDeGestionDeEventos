<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Excluye los pagos anulados de TODA consulta (sumas, relaciones, métricas), así no se puede
 * olvidar descontarlos. Para listarlos: Pago::withoutGlobalScope(PagoVigenteScope::class).
 */
class PagoVigenteScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $builder->whereNull($model->qualifyColumn('anulado_at'));
    }
}
