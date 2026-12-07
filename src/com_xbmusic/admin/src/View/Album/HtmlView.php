<?php
/*******
 * @package xbMusic
 * @filesource admin/src/View/Album/HtmlView.php
 * @version 0.1.3.0 3rd December 2026
 * @author Roger C-O
 * @copyright Copyright (c) Roger Creagh-Osborne, 2026
 * @license GNU/GPLv3 http://www.gnu.org/licenses/gpl-3.0.html 
 ******/

namespace Crosborne\Component\Xbmusic\Administrator\View\album;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\GenericDataException;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Crosborne\Component\Xbmusic\Administrator\Helper\XbmusicHelper;

class HtmlView extends BaseHtmlView {
    
    protected $form;
    protected $item;
//    protected $state;
    protected $canDo;
    
    public function display($tpl = null) {
        
        $this->form  = $this->getModel()->getForm();
        $this->item  = $this->getModel()->getItem();
//        $this->state = $this->get('State');
        $this->canDo = ContentHelper::getActions('com_xbmusic', 'album', $this->item->id);
        
        $this->params = $this->getModel()->getState->get('params');
        
        $this->tagparentids = $this->params->get('albumtagparents',[]);

        $this->basemusicfolder = XbmusicHelper::$musicBase;        
        // Check for errors.
        if (\count($errors = $this->getErrors())) {
            throw new GenericDataException(implode("\n", $errors), 500);
        }
        
        $this->addToolbar();
        
        parent::display($tpl);
    }
    
    protected function addToolbar() {
        Factory::getApplication()->getInput()->set('hidemainmenu', true);
        $user       = $this->getCurrentUser();
        $userId     = $user->id;
        $isNew      = ($this->item->id == 0);
        $checkedOut = !(\is_null($this->item->checked_out) || $this->item->checked_out == $userId);

        $toolbar = $this->getDocument()->getToolbar();
        
        // Built the actions for new and existing records.
        $canDo = $this->canDo;
        
        ToolbarHelper::title(
            Text::_('XBMUSIC_ADMIN_' . ($checkedOut ? 'VIEW_ALBUM_TITLE' : 'EDIT_ALBUM_TITLE')),
            'pencil-alt'
            );
        
        $itemEditable = $canDo->get('core.edit') || ($canDo->get('core.edit.own') && $this->item->created_by == $userId);
        
        if (!$checkedOut && $itemEditable) {
            $toolbar->apply('album.apply');

            $saveGroup = $toolbar->dropdownButton('save-group');
            if ($isNew) {
                $toolbar->save('album.save');
            } else {                
                $saveGroup->configure(
                    function (Toolbar $childBar) use ($canDo, $isNew) {
                        $childBar->save('album.save'); 
                        if (!$isNew && $canDo->get('core.create')) {
                            $childBar->save2copy('album.save2copy');                            
                        }
                        if ($canDo->get('core.create')) {
                            $childBar->save2new('album.save2new');
                        }
                    }
                );            
            }
        }
        
        $toolbar->cancel('album.cancel', 'JTOOLBAR_CLOSE');
        $toolbar->divider();
        $toolbar->inlinehelp();
        $toolbar->help('Album: Edit',false,'https://crosborne.uk/xbmusic/doc#albumedit');
        
    }
}
