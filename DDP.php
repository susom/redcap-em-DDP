<?php

namespace Stanford\DDP;
/** @var \Stanford\DDP\DDP $module **/

/**
 * Created by PhpStorm.
 * User: LeeAnnY
 * Date: 6/1/2018
 * Time: 9:58 AM
 */

require_once ("classes/DDP_utilities.php");
use \REDCap;

class DDP extends \ExternalModules\AbstractExternalModule
{

    /**
     * The DDP web-service pages are no-auth: REDCap core calls them server-to-server and sends no credential.
     * Require the shared secret that the admin appends to the configured DDP URLs (&ddp_key=...). Fails closed
     * when the secret has not been configured.
     */
    public function requireSharedSecret()
    {
        $expected = (string) $this->getSystemSetting('ddp-shared-secret');
        $provided = isset($_GET['ddp_key']) ? (string) $_GET['ddp_key'] : '';
        if ($expected === '' || $provided === '' || !hash_equals($expected, $provided)) {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(array('error' => 'Not authorized'));
            exit();
        }
    }

    public function __construct()
    {
        parent::__construct();
    }


    public function emLog($obj = "Here", $detail = null, $type = "INFO") {
        $emLogger = \ExternalModules\ExternalModules::getModuleInstance('em_logger');
        $emLogger->emLog($this->PREFIX, func_get_args(), "INFO");
    }

    public function emDebug($obj = "Here", $detail = null, $type = "DEBUG") {
        if ($this->getSystemSetting('enable-system-debug-logging') || ( !empty($_GET['pid']) && $this->getProjectSetting('enable-project-debug-logging'))) {
            $emLogger = \ExternalModules\ExternalModules::getModuleInstance('em_logger');
            $emLogger->emLog($this->PREFIX, func_get_args(), "DEBUG");
        }
    }

    public function emError($obj = "Here", $detail = null, $type = "ERROR") {
        $emLogger = \ExternalModules\ExternalModules::getModuleInstance('em_logger');
        $emLogger->emLog($this->PREFIX, func_get_args(), "ERROR");
    }

}