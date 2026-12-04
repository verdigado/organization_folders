<?php

namespace OCA\OrganizationFolders\Errors\Api;

use OCA\OrganizationFolders\Model\Principal;
use OCA\OrganizationFolders\Model\OrganizationFolder;
use OCA\OrganizationFolders\Enum\PrincipalType;

class PrincipalAlreadyOrganizationFolderMember extends ApiError {
	public function __construct(
        public readonly Principal $principal,
        public readonly OrganizationFolder $organizationFolder,
    ) {
		$parameters = [
			$principal->getFriendlyName(),
			$principal->getId(),
			$organizationFolder->getName(),
			$organizationFolder->getId(),
		];

		if($principal->getType() === PrincipalType::USER) {
			parent::__construct(
				...$this->t('The user "%1$s" (ID: %2$s) has already been added to organization folder "%3$s" (ID: %4$s)', $parameters));
		} else if($principal->getType() === PrincipalType::GROUP) {
			parent::__construct(
				...$this->t('The group "%1$s" (ID: %2$s) has already been added to organization folder "%3$s" (ID: %4$s)', $parameters),
			);
		} else if($principal->getType() === PrincipalType::ORGANIZATION_MEMBER) {
			parent::__construct(
				...$this->t('The organization members of "%1$s" (ID: %2$s) have already been added to organization folder "%3$s" (ID: %4$s)', $parameters),
			);
		} else if($principal->getType() === PrincipalType::ORGANIZATION_ROLE) {
			parent::__construct(
				...$this->t('The organization role "%1$s" (ID: %2$s) has already been added to organization folder "%3$s" (ID: %4$s)', $parameters),
			);
		}
	}
}
