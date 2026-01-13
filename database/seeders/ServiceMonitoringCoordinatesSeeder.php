<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ServiceMonitoringCoordinatesSeeder extends Seeder
{
    public function run()
    {
        $coordinates = [
            '111401010420' => ['latitude' => -6.2001636611129, 'longitude' => 106.84256153226015],
            '111401010416' => ['latitude' => -1.2654427889648598, 'longitude' => 116.86689606682562],
            '111401010414' => ['latitude' => -0.4685760445564431, 'longitude' => 117.15923473798853],
            '111401010446' => ['latitude' => -8.669053036494324, 'longitude' => 115.21254848978606],
            '111401010401' => ['latitude' => -3.2103658739107903, 'longitude' => 104.64691963157914],
            '111401010398' => ['latitude' => -3.7604429872273415, 'longitude' => 102.26848105334275],
            '111401010391' => ['latitude' => -8.132170670023813, 'longitude' => 113.711503173002],
            '111401010399' => ['latitude' => -1.6136395525751703, 'longitude' => 103.51690227376169],
            '111401010411' => ['latitude' => 3.449627311813696, 'longitude' => 117.6322563450954],
            '111401010400' => ['latitude' => -5.362203597495141, 'longitude' => 105.2446204971841],
            '111401010395' => ['latitude' => -7.7912364963793355, 'longitude' => 110.39408965337388],
            '111401010406' => ['latitude' => 5.204135602375133, 'longitude' => 97.0665774938252],
            '111401010443' => ['latitude' => -8.446183903833674, 'longitude' => 115.4033604107959],
            '111401010393' => ['latitude' => -7.4047960022028825, 'longitude' => 109.24734255293266],
            '111401010407' => ['latitude' => 3.558588714308712, 'longitude' => 98.65976461075675],
            '111401010428' => ['latitude' => -4.01056607936198, 'longitude' => 122.51983970334398],
            '111401010436' => ['latitude' => -3.403939658810906, 'longitude' => 119.30561955334113],
            '111401010415' => ['latitude' => -0.05937553684800603, 'longitude' => 109.34708113984206],
            '111401010397' => ['latitude' => -2.070443176602952, 'longitude' => 106.0786390509253],
            '111401010412' => ['latitude' => -0.21307577365221272, 'longitude' => 109.47157628550089],
            '111401010393111401010393' => ['latitude' => -7.4047960022028825, 'longitude' => 109.24734255293266],
        ];

        foreach ($coordinates as $serviceId => $coords) {
            DB::table('service_monitoring')
                ->where('service_id', $serviceId)
                ->update([
                    'latitude' => $coords['latitude'],
                    'longitude' => $coords['longitude'],
                ]);
        }
    }
}