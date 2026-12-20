<?php
// Exceptions that know their HTTP status. A service throws them when a rule is broken;
// the error handler in index.php turns them into JSON with that status.

class HttpException extends Exception
{
    private $status;

    public function __construct($message, $status)
    {
        parent::__construct($message);
        $this->status = $status;
    }

    public function get_status()
    {
        return $this->status;
    }
}

// 400: missing or invalid input, or a broken business rule
class ValidationException extends HttpException
{
    public function __construct($message)
    {
        parent::__construct($message, 400);
    }
}

// 401: no token, or the token is broken or expired (AuthMiddleware), or a wrong password at login
class UnauthorizedException extends HttpException
{
    public function __construct($message)
    {
        parent::__construct($message, 401);
    }
}

// 403: logged in, but not allowed: the wrong role (RoleMiddleware) or another user's data
class ForbiddenException extends HttpException
{
    public function __construct($message)
    {
        parent::__construct($message, 403);
    }
}

// 404: the requested entity does not exist
class NotFoundException extends HttpException
{
    public function __construct($message)
    {
        parent::__construct($message, 404);
    }
}

// 503: an external API (Nominatim) is slow, down or answered with something unusable
class ExternalServiceException extends HttpException
{
    public function __construct($message)
    {
        parent::__construct($message, 503);
    }
}
