<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Arabic language strings for availability_wallet.
 *
 * @package    availability_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['ajaxerror'] = 'خطأ في الاتصال بالخادم';
$string['already_paid'] = 'تم دفع {$a->cost} من قبل';
$string['alreadypaid'] = 'لقد دفعت مقابل هذا من قبل، ولم يُخصم من رصيدك مرة أخرى.';
$string['debitdesc'] = 'بسبب الوصول إلى: {$a}';
$string['description'] = 'تقييد بالدفع من رصيد المحفظة.';
$string['eitherdescription'] = 'يجب دفع {$a->cost} للوصول. رصيدك الحالي {$a->balance} {$a->paybutton} {$a->couponform}';
$string['eithernotdescription'] = 'تم دفع تكلفة {$a->cost} من قبل. رصيدك الحالي {$a->balance}<br>';
$string['error_validnumber'] = 'أدخل تكلفة أكبر من الصفر.';
$string['fieldlabel'] = 'التكلفة';
$string['insufficientbalance'] = 'الرصيد غير كافٍ للوصول، المطلوب {$a->cost} بينما رصيدك {$a->balance}';
$string['invalidcost'] = 'خطأ: تكلفة غير صحيحة، من فضلك أدخل تكلفة صحيحة.';
$string['mobile_cost'] = 'أن تدفع {$a} من محفظتك.';
$string['mobile_costhint'] = 'أن تدفع {$a->cost} من محفظتك. للدفع افتح «{$a->page}» في هذا المقرر.';
$string['mobile_costnot'] = 'ألا تكون قد دفعت {$a} من محفظتك.';
$string['mobile_nothing'] = 'لا يوجد ما يمكن الدفع مقابله في هذا المقرر الآن.';
$string['mobile_notoffered'] = 'لا يمكن الدفع مقابل هذا الآن. حدّث المقرر وحاول مرة أخرى.';
$string['mobile_others'] = 'توجد شروط أخرى أيضًا، لذلك قد لا يكفي الدفع وحده لفتحه.';
$string['mobile_pay'] = 'ادفع';
$string['mobile_payfor'] = 'ادفع {$a}';
$string['mobile_payfree'] = 'افتح مجانًا';
$string['mobile_paysite'] = 'ادفع على الموقع';
$string['mobile_tab'] = 'المحتوى المدفوع';
$string['module'] = 'النشاط';
$string['noid'] = 'لم يتم تحديد نشاط أو قسم';
$string['paybuttonlabel'] = 'ادفع من المحفظة';
$string['paymentfailed'] = 'فشلت عملية الدفع، ولم يُخصم شيء من رصيدك.';
$string['paymentnotenought'] = 'المبلغ المدفوع غير كافٍ.';
$string['pluginname'] = 'تقييد بالدفع من المحفظة.';
$string['privacy:metadata:availability_wallet'] = 'تخزين معلومات غير حساسة عن الأنشطة والأقسام التي دفع المستخدم من أجلها';
$string['privacy:metadata:availability_wallet:cmid'] = 'معرف النشاط إذا كان هو ما دفع المستخدم من أجله.';
$string['privacy:metadata:availability_wallet:cost'] = 'تكلفة العنصر المدفوع.';
$string['privacy:metadata:availability_wallet:courseid'] = 'معرف المقرر الذي كان فيه العنصر.';
$string['privacy:metadata:availability_wallet:sectionid'] = 'معرف القسم إذا كان هو ما دفع المستخدم من أجله.';
$string['privacy:metadata:availability_wallet:userid'] = 'معرف المستخدم.';
$string['success'] = 'تمت عملية الدفع بنجاح';
$string['title'] = 'الدفع من المحفظة';
