<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting_bill extends Model
{
    use HasFactory;
    protected $primaryKey = 'id';
    protected $table = 'setting_bill';
    public $timestamps = true;
    protected $fillable = [
        'type', 'company_name', 'address', 'tax_no', 'branch_no',
        'phone', 'email', 'type_doc', 'detail_footer', 'detail_doc'
    ];

    // ประเภทธุรกิจ (คอลัมน์ type) — แบบ Horga
    const TYPE_PERSON        = 0; // บุคคลธรรมดา
    const TYPE_COMPANY_VAT   = 1; // บริษัท/หจก - จดภาษีมูลค่าเพิ่มแล้ว (เดิม "นิติบุคคล")
    const TYPE_COMPANY_NOVAT = 2; // บริษัท/หจก - ยังไม่เข้าระบบภาษีมูลค่าเพิ่ม

    public static function typeOptions()
    {
        return [
            self::TYPE_PERSON        => 'บุคคลธรรมดา',
            self::TYPE_COMPANY_VAT   => 'บริษัท/หจก - จดภาษีมูลค่าเพิ่มแล้ว',
            self::TYPE_COMPANY_NOVAT => 'บริษัท/หจก - ยังไม่เข้าระบบภาษีมูลค่าเพิ่ม',
        ];
    }

    // จดภาษีมูลค่าเพิ่มแล้ว -> คิด/แสดง VAT 7% ในรายงานและใบกำกับภาษี (ประเภทอื่น VAT = 0)
    public function isVatRegistered()
    {
        return (int) $this->type === self::TYPE_COMPANY_VAT;
    }

    public function isCompany()
    {
        return in_array((int) $this->type, [self::TYPE_COMPANY_VAT, self::TYPE_COMPANY_NOVAT], true);
    }

    // สำนักงาน/สาขา สำหรับหัวเอกสาร: ตัวเลขล้วน -> "สาขาที่ 00001", ข้อความ (เช่น สำนักงานใหญ่) -> แสดงตามที่กรอก
    public function branchLabel()
    {
        $no = trim((string) $this->branch_no);
        if (!$this->isCompany() || $no === '') {
            return '';
        }
        return ctype_digit($no) ? 'สาขาที่ '.$no : $no;
    }

    // ชื่อบนหัวเอกสาร (ใบแจ้งหนี้/ใบเสร็จ) — บริษัทที่กรอกสาขาไว้ ต่อท้าย "(สำนักงานใหญ่)" / "(สาขาที่ 00001)"
    public function headerName()
    {
        $label = $this->branchLabel();
        return $this->company_name.($label !== '' ? ' ('.$label.')' : '');
    }

    // หัวบิลของสาขา (ตั้งค่าที่ /setting/manage-bill) ใช้กับใบแจ้งหนี้/ใบเสร็จทุกแบบ
    // สาขาที่ยังไม่เคยตั้งค่า -> ใช้ชื่อ/ที่อยู่/เบอร์ของสาขาแทน (ไม่ save) ให้ template เรียก ->company_name ได้เสมอ
    public static function forBranch($branch_id = null)
    {
        $branch_id = $branch_id ?: session('branch_id');

        $setting = static::where('ref_branch_id', $branch_id)->first();
        if ($setting) {
            return $setting;
        }

        $branch = Branch::find($branch_id);
        $setting = new static;
        $setting->ref_branch_id = $branch_id;
        $setting->company_name = optional($branch)->name;
        $setting->address = optional($branch)->address;
        $setting->phone = optional($branch)->phone;
        $setting->email = optional($branch)->email;
        return $setting;
    }

}
