<?php

use Horde\Core\Config\ConfigLoader;
use Horde\Injector\Injector;
use Horde\Nag\NagConfig;

/**
 * The factory for the tasklists handler.
 *
 * See the enclosed file LICENSE for license information (GPL). If you
 * did not receive this file, see http://www.horde.org/licenses/gpl.
 *
 * @author  Gunnar Wrobel <wrobel@pardus.de>
 * @package Nag
 */
class Nag_Factory_Tasklists
{
    /**
     * Tasklists drivers already created.
     *
     * @var array
     */
    private $_instances = [];

    /**
     * The injector.
     *
     * @var Horde_Injector|Injector
     */
    private $_injector;

    /**
     * Constructor.
     *
     * @param Horde_Injector|Injector $injector  The injector to use.
     */
    public function __construct(Horde_Injector|Injector $injector)
    {
        $this->_injector = $injector;
    }

    /**
     * Return a Nag_Tasklists instance.
     *
     * @return Nag_Tasklists
     */
    public function create()
    {
        $config = $this->_injector->get(NagConfig::class);
        if (null === $config->get('tasklists.driver')) {
            $driver = 'Default';
        } else {
            $driver = Horde_String::ucfirst($config->get('tasklists.driver'));
        }
        if (empty($this->_instances[$driver])) {
            $class = 'Nag_Tasklists_' . $driver;
            if (class_exists($class)) {
                $params = [];
                if ($this->_isAutoCreateEnabled()) {
                    $params['auto_create'] = true;
                }
                switch ($driver) {
                    case 'Default':
                        $params['identity'] = $this->_injector->getInstance('Horde_Core_Factory_Identity')->create();
                        break;
                }
                $this->_instances[$driver] = new $class(
                    $GLOBALS['nag_shares'],
                    $GLOBALS['registry']->getAuth(),
                    $params
                );
            } else {
                throw new Nag_Exception(sprintf('Unable to load the definition of %s.', $class));
            }
        }
        return $this->_instances[$driver];
    }

    /**
     * Whether Horde-wide share auto-creation is enabled.
     *
     * This is a global Horde setting, not a Nag setting, so it must be
     * read from the Horde configuration and not from NagConfig. If the
     * ConfigLoader cannot be resolved (for example when
     * HORDE_CONFIG_BASE is not defined in a legacy bootstrap), fall back
     * to the merged legacy $GLOBALS['conf'] array.
     *
     * @return boolean
     */
    private function _isAutoCreateEnabled()
    {
        try {
            $hordeConfig = $this->_injector->get(ConfigLoader::class)->load('horde');
            return !empty($hordeConfig->get('share.auto_create'));
        } catch (Throwable $e) {
            return !empty($GLOBALS['conf']['share']['auto_create']);
        }
    }
}
