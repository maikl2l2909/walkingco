<?php

namespace App\Http\Controllers\Admin;

use App\Models\Vendor;
use App\Services\Logger\Vendors as Logger;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class VendorsController extends Controller
{
    public function statuses(Request $request, Logger $log)
    {
        $status = 200;
        $data = [];
        try {
            $data = Vendor::getVendorsStatuses($request->all());
        } catch (\Exception $exception) {
            $log->error($exception->getMessage());
            $data['error'] = 'Getting vendors statuses failed';
            $status = 500;
        }

        return response()->json($data, $status);
    }
}
