<?php

declare(strict_types=1);

namespace OCA\OrganizationFolders\OrganizationProvider;

use OCA\OrganizationFolders\Model\OrganizationInterface;
use OCA\OrganizationFolders\Model\OrganizationRoleInterface;

use OCA\OrganizationFolders\Public\Errors\OrganizationNotFound;
use OCA\OrganizationFolders\Public\Errors\OrganizationRoleNotFound;

abstract class OrganizationProvider {
	protected $id;

	public function getId(): string {
		return $this->id;
	}

    public function getFriendlyName(): string {
		return $this->getId();
	}

	/**
	 * Get specific organization by its id (unique within OrganizationProvider)
	 * TODO: Rename to getOrganizationById()
	 * @return OrganizationInterface
	 * @throws OrganizationNotFound
	 */
	abstract public function getOrganization(int $id): OrganizationInterface;

	/**
	 * In most providers this will contain zero or one elements,
	 * but memberGroupId uniqueness across the organizations is not strictly neccessary
	 * @param string $groupId
	 * @return list<OrganizationInterface>
	 */
	abstract public function getOrganizationsByMembersGroupId(string $groupId): array;

	/**
	 * Return one level of the Organization Tree
	 *
	 *        ┌────────────────────────────┐                                           
	 *        │         Root Node          │                                           
	 *        │ (of Organization Provider) │                                           
	 *        └──┬──────────────────────┬──┘                                           
	 *           │                      │                                              
	 *           │                      │                                              
	 * ┌── ── ── │── ── ── ── ── ── ── ─│─ ── ── ─┐                                    
	 *           │                      │                                              
	 * │         ▼                      ▼         │                                    
	 *    ┌──────────────┐      ┌──────────────┐                                       
	 * │  │              │      │              │  │                                    
	 *    │Organization 1│      │Organization 2│    ◄── ── ── getSubOrganizations();      
	 * │  │              │      │              │  │                                    
	 *    └┬────────────┬┘      └┬────────────┬┘                                       
	 * │   │            │        │            │   │                                    
	 *     │            │        │            │                                        
	 * └── ├─ ── ── ── ─┤ ── ── ─┼ ── ── ── ──│── ┘                                    
	 *     │            │        │            │                                        
	 *     ▼            ▼        │            │                                        
	 *    ...          ...       ▼            ▼                                        
	 *                 ┌── ── ── ── ── ── ── ── ── ── ─┐                               
	 *                   ┌────────────┐ ┌────────────┐                                 
	 *                 │ │            │ │            │ │                               
	 *                   │ Suborg. 21 │ │ Suborg. 22 │   ◄── ── ── getSubOrganizations(2);
	 *                 │ │            │ │            │ │                               
	 *                   └────────────┘ └────────────┘                                 
	 *                 └── ── ── ── ── ── ── ── ── ── ─┘                               
	 *
	 * @return list<OrganizationInterface>
	 */
	abstract public function getSubOrganizations(?int $parentOrganizationId = null): array;

	/**
	 * Get a specific role by its id (must be unique within organization provider, not just within parent organization)
	 *
	 * @return OrganizationRoleInterface
	 * @throws OrganizationRoleNotFound
	 */
	abstract public function getRole(string $id): OrganizationRoleInterface;

	/**
	 * In most providers this will contain zero or one elements,
	 * but memberGroupId uniqueness across the roles is not strictly neccessary
	 * @param string $groupId
	 * @return list<OrganizationRoleInterface>
	 */
	abstract public function getRolesByMembersGroupId(string $groupId): array;

	/**
	 * Get all roles of a specific organization
	 * 
	 * @return list<OrganizationRoleInterface>
	 */
	abstract public function getRolesOfOrganization(int $organizationId): array;

}