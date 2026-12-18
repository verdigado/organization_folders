<?php

declare(strict_types=1);

namespace OCA\OrganizationFolders\OrganizationProvider;

use OCA\OrganizationFolders\Model\OrganizationInterface;
use OCA\OrganizationFolders\Model\OrganizationRoleInterface;

use OCA\OrganizationFolders\Public\Errors\OrganizationNotFound;
use OCA\OrganizationFolders\Public\Errors\OrganizationRoleNotFound;


/**
 * @psalm-type OrganizationsGraphNode = array{
 *     organization: OrganizationInterface,
 *     subOrganizations: list<OrganizationsGraphNode>,
 * }
 * 
 * @psalm-type OrganizationsGraphRootNode = array{
 *     organizations: list<OrganizationsGraphNode>,
 * }
 * 
 * 
 * @psalm-type CombinedGraphNode = array{
 *     organization: OrganizationInterface,
 *     subOrganizations: list<CombinedGraphNode>,
 *     roles: list<OrganizationRoleInterface>,
 * }
 * 
 * @psalm-type CombinedGraphRootNode = array{
 *     organizations: list<CombinedGraphNode>,
 * }
 */
abstract class OrganizationProvider {
	protected string $id;

	public function getId(): string {
		return $this->id;
	}

    public function getFriendlyName(): string {
		return $this->getId();
	}

	/**
	 * Get specific organization by its id (unique within OrganizationProvider)
	 * 
	 * @TODO Rename to getOrganizationById()
	 * 
	 * @return OrganizationInterface
	 * @throws OrganizationNotFound
	 */
	abstract public function getOrganization(int $id): OrganizationInterface;

	/**
	 * In most providers this will contain zero or one elements,
	 * but memberGroupId uniqueness across the organizations is not strictly neccessary
	 * 
	 * @param string $groupId
	 * @return list<OrganizationInterface>
	 */
	abstract public function getOrganizationsByMembersGroupId(string $groupId): array;

	/**
	 * Return one level of the organization tree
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
	 *     …            …        ▼            ▼                                        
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
	 * Return (sub)graph of organization tree
	 * 
	 * Default implementation builds the graph from the simpler query functions, provider
	 * should override this with a more performant provider-specific implementation if possible!
	 *
	 *        ┌────────────────────────────┐                                           
	 *        │         Root Node          │                                           
	 *        │ (of Organization Provider) │                                           
	 *        └──┬──────────────────────┬──┘                                           
	 *           │                      │                                              
	 *           │                      │                                              
	 * ┌── ── ── │── ── ── ── ── ── ── ─│─ ── ── ── ── ── ── ──┐                       
	 *           │                      │                                              
	 * │         ▼                      ▼                      │                       
	 *    ┌──────────────┐      ┌──────────────┐                                       
	 * │  │              │      │              │               │                       
	 *    │Organization 1│      │Organization 2│                 ◄── ── ── getOrganizationsGraph();
	 * │  │              │      │              │               │                       
	 *    └┬────────────┬┘      └┬────────────┬┘                                       
	 * │   │            │        │            │                │                       
	 *     │            │        │            │                                        
	 * │   │            │        │            │                │                       
	 *     │            │        │            │                                        
	 * │   ▼            ▼        │            │                │                       
	 *     …            …        ▼            ▼                                        
	 * │               ┌── ── ── ── ── ── ── ── ── ── ─┐       │                       
	 *                   ┌────────────┐ ┌────────────┐                                 
	 * │               │ │            │ │            │ │       │                       
	 *                   │ Suborg. 21 │ │ Suborg. 22 │   ◄── ── ── getOrganizationsGraph(2);
	 * │               │ │            │ │            │ │       │                       
	 *                   └┬──────────┬┘ └┬──────────┬┘                                 
	 * │               │  ▼          ▼   ▼          ▼  │       │                       
	 *                    …          …   …          …                                  
	 * │               └── ── ── ── ── ── ── ── ── ── ─┘       │                       
	 * └── ── ── ── ── ── ── ── ── ── ── ── ── ── ── ── ── ── ─┘                       
	 * 
	 * @psalm-return OrganizationsGraphRootNode|OrganizationsGraphNode
	 */
	public function getOrganizationsGraph(?int $parentOrganizationId = null): array {
		if($parentOrganizationId === null) {
			$topLevelOrganizations = $this->getSubOrganizations();

			return ["organizations" => $this->buildOrganizationGraphNodes($topLevelOrganizations)];
		} else {
			$organization = $this->getOrganization($parentOrganizationId);

			return $this->buildOrganizationGraphNode($organization);
		}
	}

	/**
	 * @param OrganizationInterface $organization
	 * 
	 * @psalm-return OrganizationsGraphNode
	 */
	private function buildOrganizationGraphNode(OrganizationInterface $organization): array {
		$subOrganizations = $this->getSubOrganizations($organization->getId());

		return ["organization" => $organization, "subOrganizations" => $this->buildOrganizationGraphNodes($subOrganizations)];
	}

	/**
	 * @param list<OrganizationInterface> $organizations
	 * 
	 * @psalm-return list<OrganizationsGraphNode>
	 */
	private function buildOrganizationGraphNodes(array $organizations): array {
		$result = [];

		foreach($organizations as $organization) {
			$result[] = $this->buildOrganizationGraphNode($organization);
		}

		return $result;
	}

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
	 * 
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


	/**
	 * Return complete combined (Organizations & OrganizationRoles) graph
	 * 
	 * Default implementation builds the graph from the simpler query functions, provider
	 * should override this with a more performant provider-specific implementation if possible!
	 *
	 *        ┌────────────────────────────────────┐                                           
	 *        │             Root Node              │                                           
	 *        │     (of Organization Provider)     │                                           
	 *        └──┬──────────────────────────────┬──┘                                           
	 *           │                              │                                              
	 *           │                              │                                              
	 * ┌── ── ── │── ── ── ── ── ── ── ── ── ── │── ── ── ── ── ── ── ── ── ── ── ──┐          
	 * │         │                              │                                   │          
	 *           ▼                              ▼                                              
	 * │  ┌──────────────┐         ┌────────────────────────────┐                   │          
	 *    │              │         │                            │                              
	 * │  │Organization 1│         │       Organization 2       │                   │          
	 *    │              │         │                            │                              
	 * │  └┬────────────┬┘         └┬──────────────────────────┬┘                   │ ◄── ── ── getCombinedGraph()
	 *     │            │           │                          │                               
	 * │   │            │           │                          │                    │          
	 *     │Roles       │SubOrgs    │Roles                     │SubOrgs                        
	 * │   │            │           │                          │                    │          
	 *     ▼            ▼           │                          │                               
	 * │   …            …           │                          │                    │          
	 *                              ▼                          ▼                               
	 * │   ┌───────────────────────────────┐    ┌───────────────────────────────┐   │          
	 *     │ ┌────────────┐ ┌────────────┐ │    │ ┌────────────┐ ┌────────────┐ │              
	 * │   │ │            │ │            │ │    │ │            │ │            │ │   │          
	 *     │ │   Role 2a  │ │   Role 2b  │ │    │ │ Suborg. 21 │ │ Suborg. 22 │ │              
	 * │   │ │            │ │            │ │    │ │            │ │            │ │   │          
	 *     │ └────────────┘ └────────────┘ │    │ └┬──────────┬┘ └┬──────────┬┘ │              
	 * │   └───────────────────────────────┘    │  ▼          ▼   ▼          ▼  │   │          
	 *                                          │  …          …   …          …  │              
	 * │                                        └───────────────────────────────┘   │          
	 *                                                                                         
	 * └── ── ── ── ── ── ── ── ── ── ── ── ── ── ── ── ── ── ── ── ── ── ── ── ── ─┘          
	 * 
	 * 
	 * @TODO before making organization provider interface stable/public:
	 *   - allow getting subgraph by passing parentOrganizationId
	 *   - add depth filter
	 * 
	 * @psalm-return CombinedGraphRootNode
	 */
	public function getCombinedGraph(): array {
		$topLevelOrganizations = $this->getSubOrganizations();

		return ["organizations" => $this->buildCombinedGraphNodes($topLevelOrganizations)];
	}

	/**
	 * @param OrganizationInterface $organization
	 * 
	 * @psalm-return CombinedGraphNode
	 */
	private function buildCombinedGraphNode(OrganizationInterface $organization): array {
		$subOrganizations = $this->getSubOrganizations($organization->getId());
		$roles = $this->getRolesOfOrganization($organization->getId());

		return [
			"organization" => $organization,
			"subOrganizations" => $this->buildCombinedGraphNodes($subOrganizations),
			"roles" => $roles,
		];
	}

	/**
	 * @param list<OrganizationInterface> $organizations
	 * 
	 * @psalm-return list<CombinedGraphNode>
	 */
	private function buildCombinedGraphNodes(array $organizations): array {
		$result = [];

		foreach($organizations as $organization) {
			$result[] = $this->buildCombinedGraphNode($organization);
		}

		return $result;
	}
}