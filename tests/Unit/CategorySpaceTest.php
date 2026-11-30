<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Repositories\OperationRepository;
use PHPUnit\Framework\TestCase;

final class CategorySpaceTest extends TestCase
{
    public function testGlobalCategoryCanBeUsedInPersonalAndHouseholdAccounts(): void
    {
        $category = ['scope' => null, 'owner_user_id' => null, 'household_id' => null];

        self::assertTrue(OperationRepository::categoryFitsSpace($category, 'personal', 12, null));
        self::assertTrue(OperationRepository::categoryFitsSpace($category, 'household', null, 34));
    }

    public function testPersonalCategoryCannotCrossOwnerOrScope(): void
    {
        $category = ['scope' => 'personal', 'owner_user_id' => '12', 'household_id' => null];

        self::assertTrue(OperationRepository::categoryFitsSpace($category, 'personal', 12, null));
        self::assertFalse(OperationRepository::categoryFitsSpace($category, 'personal', 13, null));
        self::assertFalse(OperationRepository::categoryFitsSpace($category, 'household', null, 12));
    }

    public function testHouseholdCategoryCannotCrossHouseholdOrScope(): void
    {
        $category = ['scope' => 'household', 'owner_user_id' => null, 'household_id' => '34'];

        self::assertTrue(OperationRepository::categoryFitsSpace($category, 'household', null, 34));
        self::assertFalse(OperationRepository::categoryFitsSpace($category, 'household', null, 35));
        self::assertFalse(OperationRepository::categoryFitsSpace($category, 'personal', 34, null));
    }
}
