<?php
namespace App\Controllers;

class Catalog extends BaseController
{
    private function isCustomer(): bool
    {
        return session()->get('role') === 'customer' && (bool) session()->get('user_id');
    }

    public function services()
    {
        return $this->response->setJSON(db_connect()->table('services')
            ->select('service_id, service_name, laundry_category, price, pricing_unit, description')
            ->where('is_active', 1)->orderBy('service_id')->get()->getResultArray());
    }

    public function addons()
    {
        return $this->response->setJSON(db_connect()->table('service_addons')
            ->select('addon_id, addon_name, price')
            ->where('is_active', 1)->orderBy('addon_id')->get()->getResultArray());
    }

    public function machines()
    {
        $machines = db_connect()->table('washing_machines')
            ->select('machine_id, machine_name, machine_type, status, picture')
            ->orderBy('machine_id')
            ->get()
            ->getResultArray();

        return $this->response
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate')
            ->setJSON($machines);
    }
    public function book()
    {
        if (!$this->isCustomer()) {
            return $this->response->setStatusCode(401)->setJSON(['success' => false, 'message' => 'Please sign in as a customer.']);
        }

        $serviceId = (int) $this->request->getPost('service_id');
        $machineId = (int) $this->request->getPost('machine_id');
        $weight = (float) $this->request->getPost('weight');
        $requestedStart = trim((string) $this->request->getPost('scheduled_at'));

        if ($serviceId < 1 || $machineId < 1 || $weight <= 0) {
            return $this->response->setJSON(['success' => false, 'message' => 'Choose a machine, service, and valid laundry weight.']);
        }

        $schedule = null;
        if ($requestedStart !== '') {
            $businessTimezone = new \DateTimeZone('Asia/Manila');
            $requestedDate = \DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i', $requestedStart, $businessTimezone);
            $dateErrors = \DateTimeImmutable::getLastErrors();
            if (!$requestedDate || ($dateErrors && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0)) || $requestedDate->format('Y-m-d\\TH:i') !== $requestedStart) {
                return $this->response->setJSON(['success' => false, 'message' => 'Choose a valid preferred start time.']);
            }
            if ($requestedDate <= new \DateTimeImmutable('now', $businessTimezone)) {
                return $this->response->setJSON(['success' => false, 'message' => 'The preferred start time must be in the future.']);
            }
            $schedule = $requestedDate->format('Y-m-d H:i:s');
        }

        $db = db_connect();
        $db->transBegin();
        $machine = $db->query('SELECT machine_id, machine_name, status FROM washing_machines WHERE machine_id = ? FOR UPDATE', [$machineId])->getRowArray();
        if (!$machine) {
            $db->transRollback();
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'That machine is no longer available. Refresh the page and choose another machine.']);
        }

        $machineStatus = strtolower(str_replace(['_', '-'], ' ', trim((string) $machine['status'])));
        if ($machineStatus === 'maintenance') {
            $db->transRollback();
            return $this->response->setStatusCode(409)->setJSON(['success' => false, 'code' => 'machine_unavailable', 'message' => 'This machine is under maintenance and cannot be booked.']);
        }

        $isInUse = in_array($machineStatus, ['in use', 'occupied', 'running', 'busy'], true);
        $isAvailable = in_array($machineStatus, ['available', 'idle', 'ready'], true);
        if (!$isInUse && !$isAvailable) {
            $db->transRollback();
            return $this->response->setStatusCode(409)->setJSON(['success' => false, 'code' => 'machine_unavailable', 'message' => 'This machine cannot be booked while its status is ' . $machine['status'] . '.']);
        }

        if ($isInUse && $schedule === null) {
            $db->transRollback();
            return $this->response->setStatusCode(409)->setJSON(['success' => false, 'code' => 'schedule_required', 'message' => 'This machine is in use. Choose a preferred start time to queue your request.']);
        }

        $service = $db->table('services')->where(['service_id' => $serviceId, 'is_active' => 1])->get()->getRowArray();
        if (!$service) {
            $db->transRollback();
            return $this->response->setJSON(['success' => false, 'message' => 'Service not found.']);
        }

        $tracking = 'LAV-' . strtoupper(bin2hex(random_bytes(3)));
        $db->table('laundry_orders')->insert([
            'tracking_no' => $tracking,
            'user_id' => session()->get('user_id'),
            'service_id' => $serviceId,
            'machine_id' => $machineId,
            'scheduled_at' => $schedule,
            'weight_load' => $weight,
            'total_price' => (float) $service['price'] * $weight,
            'order_status' => 'Pending',
        ]);

        if (!$db->transStatus()) {
            $db->transRollback();
            return $this->response->setStatusCode(500)->setJSON(['success' => false, 'message' => 'Your booking could not be saved. Please try again.']);
        }
        $db->transCommit();

        $message = $isInUse
            ? 'Your request is queued for ' . $requestedDate->format('M j, Y g:i A') . '. It will remain pending until the machine is available.'
            : 'Your booking request has been submitted.';

        return $this->response->setJSON(['success' => true, 'tracking_no' => $tracking, 'message' => $message]);
    }
}



