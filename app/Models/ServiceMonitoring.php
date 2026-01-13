<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceMonitoring extends Model
{
    use HasFactory;

    protected $table = 'service_monitoring';

    protected $fillable = [
        'service_id',
        'sid_id',
        'customer_name',
        'description',
        'circuit_id',
        'rx_hostname',
        'tx_hostname',
        'rx_name',
        'tx_name',
        'rx_interface',
        'tx_interface',
        'rx_kbps',
        'tx_kbps',
        'item_pooler',
        'clock',
        'latitude',
        'longitude',
        'scraped_at',
    ];

    protected $casts = [
        'scraped_at' => 'datetime',
        'clock' => 'integer',
        'rx_kbps' => 'float',
        'tx_kbps' => 'float',
        'latitude' => 'float',
        'longitude' => 'float',
        'item_pooler' => 'integer',
    ];

    public function scopeRecent($query, $hours = 24)
    {
        return $query->where('scraped_at', '>=', now()->subHours($hours));
    }

    public function scopeByServiceId($query, $serviceId)
    {
        return $query->where('service_id', $serviceId);
    }

    public function scopeToday($query)
    {
        return $query->whereDate('scraped_at', today());
    }

    public function scopeActive($query)
    {
        return $query->where('scraped_at', '>=', now()->subMinutes(30));
    }

    public function getTotalTrafficAttribute()
    {
        return $this->rx_kbps + $this->tx_kbps;
    }

    public function getIsActiveAttribute()
    {
        return $this->scraped_at && $this->scraped_at->diffInMinutes(now()) < 30;
    }
}