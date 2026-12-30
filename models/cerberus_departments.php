<?php

class CerberusDepartments extends CerberusModel
{
    const ACCESS_STANDARD   = 'standard';
    const ACCESS_ROUTED     = 'routed';
    const ACCESS_VIEW_ONLY  = 'view_only';
    const ACCESS_PUBLIC     = 'public';

    public $id                  = null;
    public $name                = null;
    public $description         = null;
    public $group               = null;
    public $bucket              = null;
    public $custom_fields       = null;
    public $access              = null;
    public $blesta_company_id   = null;

    public function __construct()
    {
        parent::__construct();

        $this->table = $this->cerberusDepartmentsTable;
        // change the protected properties to lowercase
        //foreach ($this->protectedProperties as $key => &$value) {
        //    $value = strtolower($value);
        //}
    }

    public function get()
    {
        $this->getValue($this);
        return $this;
    }

    public function load(array $data, $encrypt = true)
    {
        $this->assignValues($this, $data, $encrypt);
    }

    public function getAll(array $sort = [])
    {
        return $this->getValues($sort);
    }

    public function upsert()
    {
        return $this->save($this, $this->prepareData());
    }

    protected function prepareData()
    {
        return [
            'id'                => $this->id,
            'name'              => $this->name,
            'description'       => $this->description,
            'group'             => $this->group,
            'bucket'            => $this->bucket,
            'custom_fields'     => $this->custom_fields,
            'access'            => $this->access,
            'blesta_company_id' => $this->blesta_company_id
        ];
    }

    public function getAccessTypes()
    {
        return [self::ACCESS_PUBLIC, self::ACCESS_STANDARD, self::ACCESS_ROUTED, self::ACCESS_VIEW_ONLY];
    }

    /**
     * Whether another department of this company already uses the group and bucket pair
     *
     * @param mixed $group The Cerb group id
     * @param mixed $bucket The Cerb bucket id
     * @param int|null $exclude_id A department id to ignore (the one being edited)
     * @return bool
     */
    public function pairExists($group, $bucket, $exclude_id = null)
    {
        $record = $this->Record->select('id')
            ->from($this->table)
            ->where('blesta_company_id', '=', Configure::get('Blesta.company_id'))
            ->where('group', '=', $group)
            ->where('bucket', '=', $bucket);
        if ($exclude_id) {
            $record->where('id', '!=', $exclude_id);
        }

        return $record->numResults() > 0;
    }

    /**
     * Access type of every group and bucket pair assigned to a department of this company
     *
     * @return array Access types keyed by "group:bucket"; when pairs repeat, the lowest department id wins
     */
    public function getAccessMap()
    {
        $map = [];
        foreach ($this->getAll(['id' => 'asc']) as $department) {
            $map += [$department->group . ':' . $department->bucket => $department->access];
        }

        return $map;
    }

    /**
     * Access type for the group and bucket a ticket is in
     *
     * @return string|null The access type, or null when no department of this company is assigned to the pair
     */
    public function getAccess($group_id, $bucket_id)
    {
        $map = $this->getAccessMap();
        return $map[$group_id . ':' . $bucket_id] ?? null;
    }

    /**
     * Access type of a department of this company
     *
     * @return string|null The access type, or null when the department does not exist
     */
    public function getAccessById($id)
    {
        $row = $this->Record->select('access')
            ->from($this->table)
            ->where('blesta_company_id', '=', Configure::get('Blesta.company_id'))
            ->where('id', '=', $id)
            ->fetch();

        return $row ? $row->access : null;
    }
}
