<?php

namespace App\Models\Import;

use Illuminate\Support\Arr;
use JsonSerializable;

class Attribute implements JsonSerializable
{
    protected $value;

    protected $query;

    protected $bindings = [];

    public function __construct($data = null)
    {
        $this->fill($data);
    }

    /**
     * Fill attribute data
     *
     * @param array|mixed $data simple value (mixed) or mapping value (array)<br/>
     * <br/>
     * For Mapping value <br/>
     * <b>$query string</b> - Query to map with binding, format like laravel localize<br/>
     * <b>$bindings array<Binding></b> - Binding array to mapping with query<br/>
     * Example: <br/>
     * [
     *   "query": "{1}",
     *   "bindings": [
     *       "{1}" => "$customer.id"
     *   ]
     * ]
     */
    public function fill($data)
    {
        if (is_array($data)) {
            $this->query = Arr::get($data, 'query');

            $this->bindings = [];
            foreach ((array) Arr::get($data, 'bindings') as $bindingKey => $instanceMapKey) {
                $this->bindings[$bindingKey] = new Binding($bindingKey, $instanceMapKey);
            }
        } else {
            $this->value = $data;
        }
    }

    /**
     * Get attribute value when processing instance
     *
     * @param InstanceBag $bag
     * @return string|null
     */
    public function val(InstanceBag $bag)
    {
        if (isset($this->value)) {
            return $this->value;
        }
        if (! empty($this->query)) {
            $new_query = $this->query;

            /** @var Binding $binding */
            foreach ($this->bindings as $bindingKey => $binding) {
                $bindingValue = $binding->val($bag);
                
                // Check if binding value is null or empty for foreign key references
                if ($bindingValue === null || $bindingValue === '') {
                    // If this is a foreign key reference (likely an ID field), throw an error
                    if (strpos($binding->jsonSerialize()['value'], '.id') !== false) {
                        throw new \App\Exceptions\Import\ImportException(
                            "Foreign key reference could not be resolved: " . $binding->jsonSerialize()['value']
                        );
                    }
                }
                
                $new_query = str_replace($bindingKey, $bindingValue, $new_query);
            }

            return $new_query;
        }

        return null;
    }

    /**
     * Convert the object into something JSON serializable.
     *
     * @return array
     */
    public function jsonSerialize()
    {
        if (isset($this->value)) {
            return $this->value;
        }
        if (! empty($this->query)) {
            $bindings = [];
            /** @var Binding $binding */
            foreach ($this->bindings as $binding) {
                $binding = $binding->jsonSerialize();

                Arr::set($bindings, $binding['key'], $binding['value']);
            }

            return [
                'query'    => $this->query,
                'bindings' => $bindings,
            ];
        }

        return null;
    }

    /**
     * Validate attribute value and binding value to make sure it wont throw error when saving instance
     *
     * @param InstanceBag|null $bag
     * @throws \App\Exceptions\Import\ImportException
     */
    public function validateAttributeBinding(?InstanceBag $bag)
    {
        if (! empty($this->value)) {
            return;
        }
        if (! empty($bag) && ! empty($this->bindings)) {
            /** @var Binding $binding */
            foreach ($this->bindings as $binding) {
                $binding->validateInstanceName($bag->getNameList());
            }
        }
    }
}
