<?php

declare(strict_types=1);

namespace Xima\XimaTypo3ContentAudit\Service;

use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Type\Bitmask\Permission;

/**
* Filters records down to those on pages the current backend user may edit
*/
class PageAccessFilter
{
    private const PERMISSION_FIELDS = ['perms_userid', 'perms_groupid', 'perms_user', 'perms_group', 'perms_everybody'];

    /**
    * Keeps the rows whose page the current backend user may edit (page permissions and web mounts).
    *
    * Each row must contain the page permission columns (perms_*) and the uid of its page.
    *
    * @param list<array<string, mixed>> $rows
    * @param string $pageUidField Column holding the uid of the page the row belongs to
    * @return list<array<string, mixed>>
    */
    public function filterEditable(array $rows, string $pageUidField = 'uid'): array
    {
        $backendUser = $this->getBackendUser();
        if ($backendUser->isAdmin()) {
            return $rows;
        }

        $permissionFields = array_flip(self::PERMISSION_FIELDS);
        return array_values(array_filter(
            $rows,
            static fn(array $row): bool => $backendUser->doesUserHaveAccess(
                ['uid' => (int)$row[$pageUidField]] + array_intersect_key($row, $permissionFields),
                Permission::PAGE_EDIT
            )
        ));
    }

    public function isAdmin(): bool
    {
        return $this->getBackendUser()->isAdmin();
    }

    private function getBackendUser(): BackendUserAuthentication
    {
        return $GLOBALS['BE_USER'];
    }
}
