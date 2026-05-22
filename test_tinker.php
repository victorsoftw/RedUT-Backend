<?php
try {
    $request = request();
    $request->merge(['days' => 30]);
    $response = app('App\Http\Controllers\AdminController')->dashboardStats($request);
    echo json_encode($response);
} catch (\Exception $e) {
    echo $e->getMessage() . "\n" . $e->getTraceAsString();
}
