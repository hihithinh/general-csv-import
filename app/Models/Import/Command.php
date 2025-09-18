<?php

namespace App\Models\Import;

use App\Enums\Import\EImportCommandType;
use App\Exceptions\Import\ImportException;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Contracts\Support\Jsonable;
use Illuminate\Database\Eloquent\JsonEncodingException;
use Illuminate\Support\Arr;
use JsonSerializable;

class Command implements Arrayable, Jsonable, JsonSerializable
{
    /**
     * create,update or delete
     *
     * @var string ImportCommandType
     */
    protected $displayType;

    /**
     * create,update or delete
     *
     * @var string ImportCommandType
     */
    protected $type;

    /**
     * @var string affect table
     */
    protected string $table;

    /**
     * Name to store in $instanceBag, for later using
     */
    protected $instanceName;

    /**
     * Data to create or update instance
     *
     * @var Attribute[]
     */
    protected $data = [];

    /**
     * Data to re-create command with fresh data
     */
    protected array $rawData;

    /**
     * Data to query instances to update or delete
     *
     * @var Attribute[]
     */
    protected $queries = [];

    /**
     * Command to run before this command done
     *
     * @var array
     */
    protected $beforeCommands = [];

    /**
     * Command to run after this command done
     *
     * @var array
     */
    protected $afterCommands = [];

    /**
     * Common instance bag for all command in one root
     *
     * @var InstanceBag
     */
    protected InstanceBag $instanceBag;

    /**
     * After run this command, cash flow should re-calculate
     *
     * @var bool
     */
    protected bool $shouldReCalculateCashFlow;

    /**
     * Raw command can not be run and will throw errors when trying to run
     *
     * @var bool
     */
    protected bool $isRaw;

    /**
     * Validate errors
     *
     * @var array
     */
    protected array $validateErrors;

    /**
     * To store error context
     */
    protected $error;

    public function __construct(array $data = [], InstanceBag $bindingBag = null)
    {
        if ($bindingBag) {
            $this->instanceBag = $bindingBag;
        } else {
            $this->instanceBag = new InstanceBag();
        }

        if (! empty($data)) {
            $this->fill($data);
        }
    }

    /**
     * Getter for type variable
     *
     * @return string
     */
    public function getType()
    {
        return $this->type;
    }

    /**
     * Setter for type variable
     *
     * @return Command
     */
    public function setType(string $type)
    {
        $this->type = $type;

        return $this;
    }

    /**
     * Setter for table variable
     *
     * @return string
     */
    public function getTable()
    {
        return $this->table;
    }

    /**
     * Getter for data variable
     *
     * @return Attribute[]
     */
    public function getData()
    {
        return $this->data;
    }

    /**
     * Get parsed data to update or create
     *
     * @return array|null[]|string[]
     */
    public function getParsedData()
    {
        return array_map(function (Attribute $data) {
            return $data->val($this->instanceBag);
        }, $this->data);
    }

    /**
     * Getter for queries
     *
     * @return Attribute[]
     */
    public function getQueries()
    {
        return $this->queries;
    }

    /**
     * Get parsed data to get instance list
     *
     * @return array|null[]|string[]
     */
    public function getParsedQueries()
    {
        return array_map(function (Attribute $query) {
            return $query->val($this->instanceBag);
        }, $this->queries);
    }

    /**
     * Getter for beforeCommands variable
     *
     * @return array<Command>
     */
    public function getBeforeCommands()
    {
        return $this->beforeCommands;
    }

    /**
     * Getter for afterCommands variable
     *
     * @return array<Command>
     */
    public function getAfterCommands()
    {
        return $this->afterCommands;
    }

    /**
     * Add a command to afterCommands array
     *
     * @param Command $command
     * @return \App\Models\Import\Command
     */
    public function addAfterCommand(Command $command)
    {
        $this->afterCommands[] = $command;

        return $this;
    }

    /**
     * Getter for instance bag
     *
     * @return InstanceBag
     */
    public function getInstanceBag()
    {
        return $this->instanceBag;
    }

    /**
     * Add instance to the bag
     *
     * @return Command
     */
    public function addInstance($name, $bindingValue)
    {
        $this->instanceBag[$name] = $bindingValue;

        return $this;
    }

    /**
     * Check if this command has a instance name
     *
     * @return bool
     */
    public function hasInstanceName()
    {
        return ! ! $this->instanceName;
    }

    /**
     * Get instance name of this command
     *
     * @return string
     */
    public function getInstanceName()
    {
        return $this->instanceName;
    }

    /**
     * Set this command as a raw command, raw command can not be run and will throw exception when trying to run
     */
    public function setCommandAsRaw()
    {
        $this->isRaw = true;
    }

    public function isRawCommand()
    {
        return $this->isRaw;
    }

    public function getRawData()
    {
        return $this->rawData;
    }

    public function setRawData($data)
    {
        $this->rawData = $data;

        return $this;
    }

    /**
     * Fill command data
     *
     * @param array $data <br/>
     * <b>$type ImportCommandType</b> - Command type <br/>
     * <b>$table string</b> - process table, which is use to detect which model to use <br/>
     * <b>$name string</b> - instance name, command with a name will be store to variable
     * bag after insert/update to be use in other command's binding <br/>
     * <b>$data array</b> - Data use to insert/update <br/>
     * <b>$before array</b> - Command that will run after this command done <br/>
     * <b>$after array</b> - Command that will run after this command done <br/>
     * Sample data <br/>
     * [
     *   "type" => "create",
     *   "table" => "customer",
     *   "name" => "customer",
     *   "data": [
     *     "name" => "株式会社グッドコム",
     *     "code" => "3123382",
     *     "katakana" => "カブシキガイシャグッドコム",
     *     "telephone_number" => "03-5338-0160",
     *     "birthday" => "01/01/1980"
     *   ],
     *   "rawData": [
     *     "name" => "株式会社グッドコム",
     *   ]
     *   "error" => [
     *     "message" => "asdasdasdas",
     *     "stack" => []
     *   ],
     *   "before": [
     *      // other commands run before this command
     *   ],
     *   "after": [
     *      // other commands run after this command
     *   ],
     *   "isRaw": Boolean // Command is raw or not, raw command will not be running
     * ]
     * @throws ImportException
     */
    public function fill(array $data)
    {
        $this->displayType = Arr::get($data, 'displayType');
        $this->type = Arr::get($data, 'type');
        $this->table = Arr::get($data, 'table');
        $this->instanceName = Arr::get($data, 'name');
        $this->isRaw = ! ! Arr::get($data, 'isRaw');
        $this->shouldReCalculateCashFlow = ! ! Arr::get($data, 'shouldReCalculateCashFlow');

        $this->instanceBag->registerInstanceNameFromCommandArray($data);

        // Get raw_data
        if (! empty(Arr::get($data, 'rawData'))) {
            $this->rawData = Arr::get($data, 'rawData');
        }

        // parse data from array to Attribute
        $this->data = $this->parseDataToAttributeList((array) Arr::get($data, 'data'));

        $this->queries = $this->parseDataToAttributeList((array) Arr::get($data, 'queries'));
        // Queries is required if update or delete
        // It's dangerous if you update or delete without where, right?
        if ($this->type !== null &&
            (EImportCommandType::is($this->type, EImportCommandType::UPDATE)
            || EImportCommandType::is($this->type, EImportCommandType::DELETE))) {
            if (! is_array($this->queries) || empty($this->queries)) {
                throw (new ImportException('Queries is required for command type: update or delete'))
                    ->setContext([
                        'data' => $data,
                    ]);
            }
        }

        //region parse other command
        $this->beforeCommands = [];
        foreach ((array) Arr::get($data, 'before') as $key => $val) {
            $this->beforeCommands[$key] = new Command($val, $this->instanceBag);
        }

        $this->afterCommands = [];
        foreach ((array) Arr::get($data, 'after') as $key => $val) {
            $this->afterCommands[$key] = new Command($val, $this->instanceBag);
        }
        //endregion
    }

    private function parseDataToAttributeList(array $data)
    {
        $parsedData = [];

        foreach ($data as $key => $val) {
            try {
                $attribute = new Attribute($val);

                // validate attribute before add to data list
                $attribute->validateAttributeBinding($this->instanceBag);
            } catch (ImportException $e) {
                // Assign error to this command then assign this command as the exception context
                $this->error = [
                    'message'   => $e->getMessage(),
                    'attribute' => $val,
                    'context'   => $e->context(),
                ];
                $e->setContext([
                    'command' => $this->toArray(false),
                    'data'    => $data,
                ]);
                throw $e;
            }

            // Add attribute to data list
            $parsedData[$key] = $attribute;
        }

        return $parsedData;
    }

    /**
     * Create new instance from JSON.
     *
     * @param string $json
     * @return mixed
     * @throws \App\Exceptions\Import\ImportException
     */
    public static function fromJson(string $json)
    {
        $attributes = json_decode($json, true);

        if (JSON_ERROR_NONE !== json_last_error()) {
            throw JsonEncodingException::forModel((new static()), json_last_error_msg());
        }

        $instance = new static();
        $instance->fill($attributes);

        return $instance;
    }

    /**
     * Convert the model instance to JSON.
     *
     * @param int $options
     * @return string
     *
     * @throws \Illuminate\Database\Eloquent\JsonEncodingException
     */
    public function toJson($options = 0)
    {
        $json = json_encode($this->jsonSerialize(), $options);

        if (JSON_ERROR_NONE !== json_last_error()) {
            throw JsonEncodingException::forModel($this, json_last_error_msg());
        }

        return $json;
    }

    /**
     * Convert the model instance to an array.
     *
     * @return array
     */
    public function toArray($withDetails = true)
    {
        $result = [
            'displayType' => $this->displayType,
            'type'        => $this->type,
            'table'       => $this->table,
            'name'        => $this->instanceName,
            'data'        => array_map(function (Attribute $detail) {
                return $detail->jsonSerialize();
            }, $this->data),
            'queries'     => $this->queries,
        ];

        if ($this->isRaw) {
            $result['isRaw'] = true;
        }

        if (isset($this->rawData)) {
            $result['rawData'] = $this->rawData;
        }

        if ($this->shouldReCalculateCashFlow) {
            $result['shouldReCalculateCashFlow'] = true;
        }

        // Add error if there is error
        if (isset($this->error)) {
            $result['error'] = $this->error;
        }

        // Add validate error if there is error
        if (! empty($this->validateErrors)) {
            $result['validate_errors'] = $this->validateErrors;
        }

        // Add details commands
        if ($withDetails) {
            $result['before'] = array_map(function (Command $detail) {
                return $detail->jsonSerialize();
            }, $this->beforeCommands);
            $result['after'] = array_map(function (Command $detail) {
                return $detail->jsonSerialize();
            }, $this->afterCommands);
        }

        return $result;
    }

    /**
     * Convert the object into something JSON serializable.
     *
     * @return array
     */
    public function jsonSerialize()
    {
        return $this->toArray();
    }

    public function setValidateErrors(array $errors)
    {
        $this->validateErrors = $errors;
    }

    public function getValidateErrors()
    {
        return $this->validateErrors;
    }
}
