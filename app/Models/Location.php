<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Class Location
 * @package App\Models
 * @author The Laminar
 */
class Location extends Model
{
    use SoftDeletes;

    protected $table = 'locations';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'loc_code',
        'name',
        'address',
        'address2',
        'address3',
        'city',
        'postal_code',
        'country_code',
        'state_code',
        'region_code',
        'area_code',
        'latitude',
        'longitude',
        'is_active',
        'loc_group_code',
        'loc_size',
        'loc_rental',
        'loc_catg_code',
        'loc_catg2_code',
        'loc_catg3_code',
        'email',
        'phone',
        'mobile',
        'status_flag',
        'with_menu',
        'pos_spt_code',
        'pos_spt_tag',
        'tax_cond_code',
        'session_method',
        'stock_mode_flag',
        'stock_control_flag',
        'stock_start_date',
        'interface_data1',
        'interface_data2',
        'biz_hours',
        'timezone',
        'suspend_online_flag',
        'blk_order_type_list',
        'hide_go_flag',
        'row_version',
        'room_service_enabled',
        'room_service_hours',
    ];

    protected $casts = [
        'latitude' => 'string',
        'longitude' => 'string',
        'is_active' => 'boolean',
        'suspend_online_flag' => 'boolean',
        'hide_go_flag' => 'boolean',
        'stock_start_date' => 'datetime',
        'room_service_enabled' => 'boolean',
        'room_service_hours' => 'array',
    ];

    /**
     * Calculate distance from given coordinates using Haversine formula
     */
    public function getDistanceFrom(float $latitude, float $longitude): float
    {
        if (!$this->latitude || !$this->longitude) {
            return PHP_FLOAT_MAX;
        }

        $earthRadius = 6371; // Radius of the earth in km

        $latDelta = deg2rad($this->latitude - $latitude);
        $lonDelta = deg2rad($this->longitude - $longitude);

        $a = sin($latDelta/2) * sin($latDelta/2) +
            cos(deg2rad($latitude)) * cos(deg2rad($this->latitude)) *
            sin($lonDelta/2) * sin($lonDelta/2);

        $c = 2 * atan2(sqrt($a), sqrt(1-$a));

        return $earthRadius * $c;
    }

    /**
     * Get mapping of state codes to full names
     * 
     * @return array<string, string>
     */
    public static function getStateCodeMapping(): array
    {
        return [
            'KUL' => 'Kuala Lumpur',
            'SGR' => 'Selangor',
            'PHG' => 'Pahang',
            'JHR' => 'Johor',
            'KDH' => 'Kedah',
            'KTN' => 'Kelantan',
            'MLK' => 'Melaka',
            'NSN' => 'Negeri Sembilan',
            'PLS' => 'Perlis',
            'PNG' => 'Penang',
            'PRK' => 'Perak',
            'SBH' => 'Sabah',
            'SWK' => 'Sarawak',
            'TRG' => 'Terengganu',
            'PJY' => 'Putrajaya',
            'LBN' => 'Labuan'
        ];
    }

    /**
     * Get list of distinct states with their full names from the database
     * 
     * @return array<string, string>
     */
    public static function getDistinctStates(): array
    {
        $stateMapping = self::getStateCodeMapping();
        
        // Get distinct state codes from database
        $distinctStateCodes = self::whereNotNull('state_code')
                ->distinct()
                ->pluck('state_code')
                ->filter()
                ->toArray();
            
        $states = [];
        foreach ($distinctStateCodes as $code) {
            $states[$code] = $stateMapping[$code] ?? $code;
        }
        
        // Sort by state name
        asort($states);
        
        return $states;
    }

    /**
     * Get full state name from state code
     * 
     * @param string|null $stateCode
     * @return string|null
     */
    public static function getFullStateName(?string $stateCode): ?string
    {
        if (!$stateCode) {
            return null;
        }
        
        return self::getStateCodeMapping()[$stateCode] ?? $stateCode;
    }

    //connection on LocationServiceHour
    public function serviceHours()
    {
        return $this->hasOne(LocationServiceHour::class, 'location_id', 'id');
    }

    public function roomServiceSpots(): HasMany
    {
        return $this->hasMany(RoomServiceSpot::class, 'location_id');
    }

    //check service hours if closed
    public function isClosed()
    {
        $serviceHours = $this->serviceHours;
        
        // If no service hours defined, assume closed
        if (!$serviceHours) {
            return true;
        }
        
        $currentDay = now()->format('l');
        $dayMapping = [
            'Monday'    => 'mon',
            'Tuesday'   => 'tue',
            'Wednesday' => 'wed',
            'Thursday'  => 'thurs',
            'Friday'    => 'fri',
            'Saturday'  => 'sat',
            'Sunday'    => 'sun'
        ];
        
        // If current day not in mapping, assume closed
        if (!isset($dayMapping[$currentDay])) {
            return true;
        }
        
        $prefix = $dayMapping[$currentDay];
        $operatingHoursField = $prefix . '_operatinghrs';
        $startTimeField = $prefix . '_starttime';
        $endTimeField = $prefix . '_endtime';
        
        $operatingHours = $serviceHours->$operatingHoursField;
        
        // If explicitly marked as closed
        if ($operatingHours == "close") {
            return true;
        }
        
        // If open 24 hours
        if ($operatingHours == "24hrs") {
            return false;
        }
        
        // Check if current time is between opening and closing hours
        $currentTime = now();
        
        try {
            $startTime = \Carbon\Carbon::createFromFormat('H:i', $serviceHours->$startTimeField);
            $endTime = \Carbon\Carbon::createFromFormat('H:i', $serviceHours->$endTimeField);
            
            // If current time is between start and end time, location is open
            return !$currentTime->between($startTime, $endTime);
        } catch (\Exception $e) {
            // If any error in time parsing, assume closed
            return true;
        }
    }

    // For convenience, add an isOpen method too
    public function isOpen()
    {
        return !$this->isClosed();
    }

    // Get the current service status with details
    public function getServiceStatus()
    {
        $serviceHours = $this->serviceHours;
        $status = [
            'status' => 'Closed',
            'open_time' => null,
            'close_time' => null
        ];
        
        if (!$serviceHours) {
            return $status;
        }
        
        $currentDay = now()->format('l');
        $dayMapping = [
            'Monday'    => 'mon',
            'Tuesday'   => 'tue',
            'Wednesday' => 'wed',
            'Thursday'  => 'thurs',
            'Friday'    => 'fri',
            'Saturday'  => 'sat',
            'Sunday'    => 'sun'
        ];
        
        if (!isset($dayMapping[$currentDay])) {
            return $status;
        }
        
        $prefix = $dayMapping[$currentDay];
        $operatingHoursField = $prefix . '_operatinghrs';
        $startTimeField = $prefix . '_starttime';
        $endTimeField = $prefix . '_endtime';
        
        $operatingHours = $serviceHours->$operatingHoursField;
        
        if ($operatingHours == "24hrs") {
            $status['status'] = 'Open';
        } elseif ($operatingHours == "close") {
            $status['status'] = 'Closed';
        } else {
            try {
                $startTime = $serviceHours->$startTimeField;
                $endTime = $serviceHours->$endTimeField;
                $status['open_time'] = $startTime;
                $status['close_time'] = $endTime;
                
                $currentTime = now();
                $startTimeParsed = \Carbon\Carbon::createFromFormat('H:i', $startTime);
                $endTimeParsed = \Carbon\Carbon::createFromFormat('H:i', $endTime);
                
                if ($currentTime->between($startTimeParsed, $endTimeParsed)) {
                    $status['status'] = 'Open';
                } else {
                    $status['status'] = 'Closed';
                }
            } catch (\Exception $e) {
                // If any parsing error
                $status['status'] = 'Closed';
            }
        }
        
        return $status;
    }

    /**
     * Returns the room_service block for API responses.
     * available_hours is pre-filtered to hours that are both toggled ON
     * and fall within today's service hours.
     */
    public function getRoomServiceData(): array
    {
        if (!$this->room_service_enabled) {
            return [
                'enabled'         => false,
                'available_hours' => [],
                'spots'           => [],
            ];
        }

        $serviceStatus = $this->getServiceStatus();
        if (!$serviceStatus['open_time'] || !$serviceStatus['close_time']) {
            return ['enabled' => true, 'available_hours' => [], 'spots' => []];
        }
        $openHour  = (int) explode(':', $serviceStatus['open_time'])[0];
        $closeHour = (int) explode(':', $serviceStatus['close_time'])[0];
        $configuredHours = $this->room_service_hours ?? [];

        $availableHours = [];
        for ($h = $openHour; $h < $closeHour; $h++) {
            if (!empty($configuredHours[(string)$h])) {
                $availableHours[] = $h;
            }
        }

        $spots = $this->roomServiceSpots()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(fn($s) => [
                'id'          => $s->id,
                'name'        => $s->name,
                'description' => $s->description,
            ])
            ->values()
            ->toArray();

        return [
            'enabled'         => true,
            'available_hours' => $availableHours,
            'spots'           => $spots,
        ];
    }

    public function scopeSearch($query, $search)
    {
        if (!$search) {
            return $query;
        }
        $status = '';
        if($search === 'available') {
            $status = 'A';
        }else if($search === 'unavailable') {
            $status = 'U';
        }

        $withMenu = 0;
        if($search === 'yes') {
            $withMenu = 1;
        }else if($search === 'no') {
            $withMenu = 0;
        }

        return $query->where(function ($q) use ($search, $status, $withMenu) {
            $q->where('name', 'like', "%{$search}%")
                ->orWhere('loc_code', 'like', "%{$search}%")
                ->orWhere('address', 'like', "%{$search}%")
                ->orWhere('status_flag', $status)
                ->orWhere('with_menu', $withMenu)
                ->orWhereDate('created_at', '=', date('Y-m-d', strtotime($search)));
        });
    }
}