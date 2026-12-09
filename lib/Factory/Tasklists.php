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
                $hordeConfig = $this->_injector->get(ConfigLoader::class)->load('horde');
                if (!empty($hordeConfig->get('share.auto_create'))) {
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
}
