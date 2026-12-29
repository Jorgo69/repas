<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Laisse passer seulement les membres qui ont un des rôles demandés : middleware « role:finance,support ».
 */

declare(strict_types=1);

namespace App\Modules\Team\Middleware;

use App\Modules\Team\Models\StaffMember;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequireRole
{
    /**
     * @param  Closure(Request): Response  $next
     *
     * @throws ApiException 403 sans le bon rôle
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $staff = $request->user('staff');
        if (! $staff instanceof StaffMember || ! $staff->can(...$roles)) {
            throw new ApiException(ErrorCode::RoleRequired);
        }

        return $next($request);
    }
}
