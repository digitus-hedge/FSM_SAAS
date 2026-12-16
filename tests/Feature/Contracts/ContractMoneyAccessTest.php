<?php

namespace Tests\Feature\Contracts;

use App\Models\Contract;
use App\Models\Role;

/**
 * Role-code fix (docs/specs/Asset-QR-Reporting.md, section 12): contract value, payment terms and files show to the
 * Company Admin, Operations Manager and Finance, whatever the role is called. Written first, to prove the bug:
 * Contract::baseRoleOf() read a column `roles.base_role` that does not exist, so nobody could see the money.
 */
class ContractMoneyAccessTest extends ContractsTestCase
{
    public function test_the_three_money_roles_can_see_contract_money(): void
    {
        foreach (['company_admin', 'operations_manager', 'finance'] as $code) {
            $this->assertTrue(Contract::canSeeMoney($this->u[$code]), "$code should see contract money");
        }
    }

    public function test_the_other_roles_cannot_see_contract_money(): void
    {
        foreach (['front_desk', 'field_technician', 'team_lead'] as $code) {
            $this->assertFalse(Contract::canSeeMoney($this->u[$code]), "$code should not see contract money");
        }
        $this->assertFalse(Contract::canSeeMoney(null));
    }

    public function test_a_custom_role_based_on_finance_sees_it_and_one_based_on_front_desk_does_not(): void
    {
        $fin = Role::create(['tenant_id' => $this->t->id, 'code' => 'finance_assistant', 'name' => 'Finance assistant', 'is_standard' => false, 'based_on_code' => 'finance']);
        $fd  = Role::create(['tenant_id' => $this->t->id, 'code' => 'desk_helper', 'name' => 'Desk helper', 'is_standard' => false, 'based_on_code' => 'front_desk']);

        $a = $this->makeUser($this->t, 'finance_assistant', 'fa@x.test');
        $a->forceFill(['role_id' => $fin->id])->save();
        $b = $this->makeUser($this->t, 'desk_helper', 'dh@x.test');
        $b->forceFill(['role_id' => $fd->id])->save();

        $this->assertTrue(Contract::canSeeMoney($a->fresh()));
        $this->assertFalse(Contract::canSeeMoney($b->fresh()));
    }
}
