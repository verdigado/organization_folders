<?php

declare(strict_types=1);

namespace OCA\OrganizationFolders\Model;

use OCA\OrganizationFolders\Interface\TableSerializable;

use OCP\IL10N;

interface OrganizationRoleInterface extends \JsonSerializable, TableSerializable {

	public function getProviderId(): string;

	public function getId(): string;

	public function getOrganizationId(): int;

	public function getFriendlyName(): string;

	public function getMembersGroup(): string;

	public function getCategory(): OrganizationRoleCategoryInterface;

	/**
	 * @param IL10N $l10n
	 * @param array $params
	 * @return array{"Id": string, "Name": string, "Organization Id": int, "Members Group": string, "Category": string}
	 */
	public function tableSerialize(IL10N $l10n, ?array $params = null): array;
}