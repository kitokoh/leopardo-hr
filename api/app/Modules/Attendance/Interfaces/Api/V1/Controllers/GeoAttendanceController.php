<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Http\Middleware\IdempotencyMiddleware;
use App\Http\Controllers\Controller;
use App\Modules\Attendance\Application\Actions\ProcessGeoEntry;
use App\Modules\Attendance\Application\Actions\ProcessGeoExit;
use App\Modules\Attendance\Application\DTOs\GeoEventDTO;
use App\Modules\Attendance\Domain\Exceptions\OutsideGeofenceException;
use App\Modules\Attendance\Domain\Exceptions\SessionAlreadyOpenException;
use App\Modules\Attendance\Interfaces\Api\V1\Requests\GeoEventRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

/**
 * Endpoints mobiles — réception des événements GPS depuis l'app employé.
 * Middleware: auth:sanctum + tenant
 */
class GeoAttendanceController extends Controller
{
    public function __construct(
        private readonly ProcessGeoEntry $processEntry,
        private readonly ProcessGeoExit $processExit,
    ) {}

    /**
     * POST /api/v1/attendance/geo-events
     *
     * Reçoit un événement zone_enter ou zone_exit depuis le mobile.
     */
    public function event(GeoEventRequest $request, IdempotencyMiddleware $replay): JsonResponse
    {
        return $replay->runAfterAuthorization($request, fn (): JsonResponse => $this->processEvent($request));
    }

    private function processEvent(GeoEventRequest $request): JsonResponse
    {
        /** @var Employee $employee */
        $employee = request()->user();
        $company = currentCompany();

        $dto = GeoEventDTO::fromRequest(
            employeeId: $employee->id,
            companyId: (string) $company->id,
            data: $request->validated(),
        );

        try {
            $result = match ($dto->eventType) {
                'zone_enter' => $this->processEntry->execute($dto),
                'zone_exit' => $this->processExit->execute($dto),
                default => null,
            };

            if ($result === null) {
                return response()->json([
                    'message' => __('attendance.geo_event_no_session'),
                    'data' => null,
                ]);
            }

            return response()->json([
                'message' => __('attendance.geo_event_processed'),
                'data' => [
                    'session_id' => $result->id,
                    'status' => $result->status,
                    'started_at' => $result->started_at->toIso8601String(),
                    'ended_at' => $result->ended_at?->toIso8601String(),
                    'duration_seconds' => $result->duration_seconds,
                ],
            ], 201);

        } catch (SessionAlreadyOpenException $e) {
            return response()->json([
                'message' => __('errors.SESSION_ALREADY_OPEN'),
                'code' => 'SESSION_ALREADY_OPEN',
            ], 409);

        } catch (OutsideGeofenceException $e) {
            // #3810 : le message brut (distances en mètres) ne sort plus — le
            // code stable suffit au client ; le détail reste en logs serveur.
            Log::warning('geo_attendance.outside_geofence', ['employee_id' => $request->user()?->id, 'error' => $e->getMessage()]);

            return response()->json([
                'message' => __('errors.OUTSIDE_GEOFENCE'),
                'code' => 'OUTSIDE_GEOFENCE',
            ], 422);
        }
    }
}
