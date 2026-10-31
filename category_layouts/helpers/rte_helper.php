<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

use ExpressionEngine\Addons\Rte\RteHelper;

class Rte_helper //extends Helper
{

    private static $_loaded_js = []; // load once

    /**
     * Gets the Rte config JS form field toolsets.
     *
     * @param $rteFields
     *
     * @return $data as JS
     */
    public function getJsFromFieldToolsets($rteFields)
    {
        $data = '';

        ee()->load->library('cp');
        ee()->load->library('javascript');

        // Get assets
        $rte_path = PATH_THEMES_GLOBAL_ASSET . 'javascript/' . PATH_JS . '/fields/rte/';

        foreach($rteFields as $fieldId => $toolsetId) {
            if ( ! empty($toolsetId)) {
                $toolset = ee('Model')->get('rte:Toolset')->filter('toolset_id', $toolsetId)->first();
            } else {
                $toolset = ee('Model')->get('rte:Toolset')->first();
            }

            // Get assets
            if (!in_array($toolset->toolset_type, self::$_loaded_js)) {
                if ($toolset->toolset_type == 'ckeditor' && is_file($rte_path . 'ckeditor/ckeditor.js')) {
                    $data .= file_get_contents( $rte_path . 'ckeditor/ckeditor.js' )."\n\n";
                }
                if ($toolset->toolset_type == 'redactor' && is_file($rte_path . 'redactor/redactor.min.js')) {
                    $data .= file_get_contents( $rte_path . 'redactor/redactor.min.js' )."\n\n";
                }
                if ($toolset->toolset_type == 'redactorX' && is_file($rte_path . 'redactorx/redactor.min.js')) {
                    $data .= file_get_contents( $rte_path . 'redactorx/redactor.min.js' )."\n\n";
                }
                self::$_loaded_js[] = $toolset->toolset_type;
            }
        }

        $data .= file_get_contents( $rte_path . 'rte.js')."\n\n";


        // Create RTE
        foreach($rteFields as $fieldId => $toolsetId) {

            // Fields require IDs
            $data .= NL.'$("textarea[name='.$fieldId.']").attr("id", "'.$fieldId.'");'.NL;

            $configHandle = RteHelper::insertConfigJsById($toolsetId);

            // capture the scripts
            $globalJs = ee()->javascript->get_global();
            preg_match('/<script[^>]*?>([\s\S]*?)<\/script>/', $globalJs, $matches);
            $data .= $matches[1];

            $defer = false;
            $data .= 'new Rte("' . $fieldId . '", "' . $configHandle . '", ' . ($defer ? 'true' : 'false') . ');';    
        }

        // enable image browser
        $data .= "window.Rte_browseImages = function(sourceElement, params) {
                    Rte.loadEEFileBrowser(sourceElement, params, false, 'image');
                };";

        return $data;

    }

}
