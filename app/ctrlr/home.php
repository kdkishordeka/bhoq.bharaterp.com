<?php

class home extends Controller {

    public function index() {
        Session::apiHeader();
        if (!Session::is_login()) {
            header("Location: /user/signin");
            exit();
        }

        if (Session::getString(Session::LANGUAGE_KEY) == "") {
            Session::setSession(Session::LANGUAGE_KEY, "en");
            $languageFile = dirname(dirname(__DIR__)) . '/lang/en.json';
            $translations = is_file($languageFile) ? json_decode(file_get_contents($languageFile), true) : [];
            Session::setSession(Session::LANGUAGE, is_array($translations) ? $translations : []);
        }

        $rmsEnabled = Module::getStatus(Module::TABLE_ORDER);
        $canReadRms = $rmsEnabled && UserSettings::canRead(UserSettings::TABLE_ORDER);
        $rmsLinks = [];
        if ($rmsEnabled && UserSettings::canCreate(UserSettings::TABLE_ORDER)) {
            $rmsLinks['/order/dashboard'] = 'RMS Dashboard';
        }
        if ($canReadRms) {
            $rmsLinks += [
                '/order/live_queue' => 'Live Queue',
                '/order/kitchen_display' => 'Kitchen Display',
            ];
        }

        $hotelEnabled = Module::getStatus(Module::ROOM_BOOKING);
        $canReadHotel = $hotelEnabled && UserSettings::canRead(UserSettings::HOTEL_DASHBOARD);
        $hotelMenu = $hotelEnabled ? array_column(Menu::getHotelManagement(), 'label', 'url') : [];
        $hotelLinks = array_intersect_key($hotelMenu, array_flip([
            '/hmbooking/dashboard', '/hmbooking', '/hmbooking/room_booking',
            '/hmbooking/housekeeping', '/order/hotel_food',
        ]));

        header('Cache-Control: private, no-store');
        $this->load_data('home/operations_dashboard', [
            'canReadRms' => $canReadRms,
            'rmsLinks' => $rmsLinks,
            'canReadHotel' => $canReadHotel,
            'hotelLinks' => $hotelLinks ?: array_slice($hotelMenu, 0, 5, true),
        ]);
    }

}
