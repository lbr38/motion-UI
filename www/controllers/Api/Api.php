<?php

namespace Controllers\Api;

use Exception;

class Api
{
    private $method;
    private $uri;
    private $route;
    private $data;

    public function __construct()
    {
        /**
         *  Exit if method is not allowed
         */
        if ($_SERVER['REQUEST_METHOD'] != 'GET' and $_SERVER['REQUEST_METHOD'] != 'POST' and $_SERVER['REQUEST_METHOD'] != 'PUT' and $_SERVER['REQUEST_METHOD'] != 'DELETE') {
            http_response_code(405);
            echo json_encode(["return" => "405", "message_error" => array('Method not allowed.')]);
            exit;
        }

        /**
         *  Authenticate the request
         */
        $this->authenticate();

        /**
         *  Get method
         */
        $this->method = $_SERVER['REQUEST_METHOD'];

        /**
         *  Retrieve data
         */
        $this->data = json_decode(file_get_contents("php://input"));

        /**
         *  Quit on error if no data was sent
         */
        if (empty($this->data)) {
            self::returnError(400, 'Missing data.');
        }

        /**
         *  Retrieve URI
         */
        $this->uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $this->uri = explode('/', $this->uri);

        /**
         *  Get route from URI
         */
        $this->route = $this->uri[3] ?? '';

        /**
         *  Quit if autoload has encountered any error
         */
        if (__LOAD_GENERAL_ERROR != 0) {
            http_response_code(503);
            echo json_encode(["return" => "503", "message_error" => array('motion-UI configuration error. Please contact the administrator.')]);
            exit;
        }

        /**
         *  Check if method and URI are specified
         */
        if (empty($_SERVER['REQUEST_METHOD'])) {
            throw new Exception('No method specified.');
        }
        if (empty($_SERVER['REQUEST_URI'])) {
            throw new Exception('No route specified.');
        }
    }

    /**
     *  Authenticate the request with the API token
     *  The API is only meant to be used by the motion event scripts (bin/on_event_*), which send the token generated
     *  at container startup in the Authorization header: "Authorization: Bearer <token>"
     */
    private function authenticate(): void
    {
        if (empty($_SERVER['HTTP_AUTHORIZATION']) or !str_starts_with($_SERVER['HTTP_AUTHORIZATION'], 'Bearer ')) {
            self::returnError(401, 'Authentication required.');
        }

        if (!is_readable(API_TOKEN_FILE)) {
            self::returnError(503, 'API token is not configured. Please restart the container.');
        }

        $token = trim(file_get_contents(API_TOKEN_FILE));

        if (empty($token) or !hash_equals($token, substr($_SERVER['HTTP_AUTHORIZATION'], 7))) {
            self::returnError(401, 'Invalid API token.');
        }
    }

    /**
     *  Run API
     */
    public function run()
    {
        try {
            /**
             *  If this server API status was requested
             */
            if ($this->route == 'status') {
                http_response_code(201);
                echo json_encode(["return" => "201", "status" => 'OK']);
                exit;
            }

            /**
             *  Check if route is valid by checking if corresponding controller exists
             */
            if (!file_exists(ROOT . '/controllers/Api/' . ucfirst($this->route) . '/' . ucfirst($this->route) . '.php')) {
                throw new Exception('No matching route.');
            }

            $apiControllerPath = '\Controllers\Api\\' . ucfirst($this->route) . '\\' . ucfirst($this->route);

            /**
             *  Call API controller
             */
            $myapiController = new $apiControllerPath($this->method, $this->uri, $this->data);
            $resultArray = $myapiController->execute();
            self::returnSuccess($resultArray);
        } catch (Exception $e) {
            self::returnError(400, $e->getMessage());
            exit;
        }
    }

    /**
     *  Return 201 with specified results
     */
    private static function returnSuccess(array $results)
    {
        $returnArray = array('return' => 201);
        $returnArray = array_merge($returnArray, $results);

        http_response_code(201);
        echo json_encode($returnArray);
        exit;
    }

    /**
     *  Return error
     */
    private static function returnError(int $code, string $message)
    {
        http_response_code($code);
        echo json_encode(['return' => $code, 'message_error' => array($message)]);
        exit;
    }
}
