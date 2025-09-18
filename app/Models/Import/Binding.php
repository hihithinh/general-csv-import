<?php

namespace App\Models\Import;

use App\Exceptions\Import\ImportException;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use JsonSerializable;

class Binding implements JsonSerializable
{
    protected string $bindingKey;

    protected string $bindingValue;

    protected string $instanceName;

    protected string $instanceMapKey;

    public function __construct(string $bindingKey, $instanceMapKey)
    {
        $this->fill($bindingKey, $instanceMapKey);
    }

    /**
     * @param string $bindingKey binding key, wrap with {}
     * @param $instanceMapKey
     * @throws \App\Exceptions\Import\ImportException
     */
    public function fill(string $bindingKey, $instanceMapKey)
    {
        $this->bindingKey = $bindingKey;

        // Bind with instance name or with exact value
        if (Str::startsWith($instanceMapKey, '$')) {
            // validate $instanceMapKey
            if (count(explode('.', $instanceMapKey)) <= 1) {
                throw (new ImportException('Binding syntax error'))
                    ->setContext([
                        'instanceMapKey' => $instanceMapKey,
                    ]);
            }

            // Remove variable character ($) from instanceMapKey
            $this->instanceMapKey = Str::replaceFirst('$', '', $instanceMapKey);

            // Get $instanceName from $instanceMapKey
            $this->instanceName = explode('.', $this->instanceMapKey)[0];
        } // Bind with exact value
        else {
            $this->bindingValue = $instanceMapKey;
        }
    }

    /**
     * Get binding value when processing instance
     *
     * @param InstanceBag $bag
     * @return array|\ArrayAccess|mixed|string
     */
    public function val(InstanceBag $bag)
    {
        if (isset($this->bindingValue)) {
            return $this->bindingValue;
        }

        return Arr::get(
            $bag,
            $this->instanceMapKey
        );
    }

    /**
     * Convert the object into something JSON serializable.
     *
     * @return array
     */
    public function jsonSerialize()
    {
        if (isset($this->bindingValue)) {
            return [
                'key'   => $this->bindingKey,
                'value' => $this->bindingValue,
            ];
        }

        return [
            'key'   => $this->bindingKey,
            'value' => "$$this->instanceMapKey",
        ];
    }

    /**
     * Validate if the instance name was registered in instance name list
     *
     * @param array $instanceNameList
     * @throws \App\Exceptions\Import\ImportException
     */
    public function validateInstanceName(array $instanceNameList)
    {
        if (! isset($this->bindingValue) && ! in_array($this->instanceName, $instanceNameList)) {
            throw (new ImportException('$instanceName not found in $instanceNameList'))
                ->setContext([
                    'instanceName'      => $this->instanceName,
                    '$instanceNameList' => $instanceNameList,
                ]);
        }
    }
}
