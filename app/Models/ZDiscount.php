<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ZDiscount extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'z_discounts';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'disc_code',
        'disc_desc',
        'disc_short_desc',
        'source_flag',
        'apply_method',
        'disc_method',
        'base_flag',
        'open_flag',
        'member_flag',
        'cust_credit_flag',
        'inactive_flag',
        'created_date',
        'last_rev_date',
        'row_version',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'open_flag' => 'boolean',
        'cust_credit_flag' => 'boolean',
        'inactive_flag' => 'boolean',
        'created_date' => 'datetime',
        'last_rev_date' => 'datetime',
    ];

    /**
     * Create or update discount from Zeoniq API response
     *
     * @param array $discountData
     * @return ZDiscount
     */
    public static function createOrUpdateFromZeoniq(array $discountData)
    {
        return self::updateOrCreate(
            ['disc_code' => $discountData['DiscCode']],
            [
                'disc_desc' => $discountData['DiscDesc'],
                'disc_short_desc' => $discountData['DiscShortDesc'] ?? null,
                'source_flag' => $discountData['SourceFlag'] ?? null,
                'apply_method' => $discountData['ApplyMethod'] ?? null,
                'disc_method' => $discountData['DiscMethod'] ?? null,
                'base_flag' => $discountData['BaseFlag'] ?? null,
                'open_flag' => $discountData['OpenFlag'] ?? false,
                'member_flag' => $discountData['MemberFlag'] ?? null,
                'cust_credit_flag' => $discountData['CustCreditFlag'] ?? false,
                'inactive_flag' => $discountData['InactiveFlag'] ?? false,
                'created_date' => $discountData['CreatedDate'] ?? null,
                'last_rev_date' => $discountData['LastRevDate'] ?? null,
                'row_version' => $discountData['RowVersion'] ?? null,
            ]
        );
    }

    public function scopeSearch($query, $search)
    {
        if (!$search) {
            return $query;
        }

        return $query->where(function ($q) use ($search) {
            $q->where('disc_code', 'like', "%{$search}%")
                ->orWhere('disc_desc', 'like', "%{$search}%")
                ->orWhere('disc_short_desc', 'like', "%{$search}%")
                ->orWhere('source_flag', 'like', "%{$search}%")
                ->orWhere('apply_method', 'like', "%{$search}%")
                ->orWhere('disc_method', 'like', "%{$search}%")
                ->orWhere('base_flag', 'like', "%{$search}%")
                ->orWhere('open_flag', 'like', "%{$search}%")
                ->orWhere('member_flag', 'like', "%{$search}%")
                ->orWhere('cust_credit_flag', 'like', "%{$search}%")
                ->orWhere('inactive_flag', 'like', "%{$search}%")
                ->orWhereDate('created_at', '=', date('Y-m-d', strtotime($search)))
                ->orWhereDate('last_rev_date', '=', date('Y-m-d', strtotime($search)));
        });
    }

    //zq_vouchers
    public function zq_vouchers()
    {
        return $this->hasOne(ZQVoucher::class, 'code', 'disc_code');
    }

    //connect to AdvocadoVouchers
    public function advocado_vouchers()
    {
        return $this->hasOne(AdvocadoVouchers::class, 'zdiscount_id', 'id');
    }
}