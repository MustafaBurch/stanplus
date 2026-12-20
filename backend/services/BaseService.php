<?php
require_once __DIR__ . '/../utils/exceptions.php';
require_once __DIR__ . '/../utils/Validator.php';

// BaseService: the CRUD steps that every service shares.
// A child service says which fields the client may send and fills validate() with its rules.
// Services receive values and return values (or throw); they never read HTTP or write SQL.
class BaseService
{
    protected $dao;
    protected $entity_name;          // used in messages: "City not found."
    protected $create_fields = [];   // the fields a client may send when creating
    protected $update_fields = [];   // the fields a client may send when updating

    // The DAO comes in through the constructor (a real one in the app, another one in a test)
    public function __construct($dao, $entity_name)
    {
        $this->dao = $dao;
        $this->entity_name = $entity_name;
    }

    public function get_all()
    {
        return $this->dao->get_all();
    }

    // "Not found" is an exception (404), not a null that someone forgets to check
    public function get_by_id($id)
    {
        $entity = $this->dao->get_by_id($id);
        if ($entity === null) {
            throw new NotFoundException("{$this->entity_name} not found.");
        }
        return $entity;
    }

    // Returns the saved entity read again, so it includes joined fields (e.g. city_name).
    // $server_fields are set by the server, never by the client: e.g. ["user_id" => 3] from the token.
    public function add($data, $server_fields = [])
    {
        $data = array_merge($this->clean($data, $this->create_fields), $server_fields);
        $this->validate($data);
        $saved = $this->dao->add($this->before_save($data));
        return $this->get_by_id($saved["id"]);
    }

    // The client may send only some fields: the rules are checked on the whole (merged) row,
    // but only the sent fields are saved.
    public function update($id, $data)
    {
        $existing = $this->get_by_id($id);
        $data = $this->clean($data, $this->update_fields);
        if (empty($data)) {
            throw new ValidationException("Nothing to update.");
        }
        $this->validate(array_merge($existing, $data), $id);

        // before_save() may remove fields (e.g. an empty status); then nothing changes
        $changes = $this->before_save($data, $existing);
        if (!empty($changes)) {
            $this->dao->update($changes, $id);
        }
        return $this->get_by_id($id);
    }

    public function delete($id)
    {
        $this->get_by_id($id);   // 404 if it doesn't exist
        $this->dao->delete($id);
    }

    // A user may only see and change their own rows (inquiries, favorites); an admin may see all.
    // $user is the logged-in user from the token: ["id" => 3, "role" => "user", ...]
    protected function check_owner($entity, $user)
    {
        if ($user["role"] !== "admin" && $entity["user_id"] !== $user["id"]) {
            throw new ForbiddenException("This " . strtolower($this->entity_name) . " belongs to another user.");
        }
    }

    // Keeps only the allowed fields (never trust the client), trims text
    // and turns "" (an empty form field) into null
    protected function clean($data, $fields)
    {
        if (!is_array($data)) {
            return [];
        }
        $clean = [];
        foreach ($fields as $field) {
            if (array_key_exists($field, $data)) {
                $value = is_string($data[$field]) ? trim($data[$field]) : $data[$field];
                $clean[$field] = $value === "" ? null : $value;
            }
        }
        return $clean;
    }

    // The rules of one entity; $id is null when a new entity is created
    protected function validate($entity, $id = null)
    {
    }

    // Last changes before saving (e.g. hash a password); $existing is the old row on update
    protected function before_save($data, $existing = null)
    {
        return $data;
    }
}
