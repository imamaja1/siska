<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');
/**
 * Ajax Class
 *
 * @package		CodeIgniter
 * @subpackage	Libraries
 * @category	Ajax
 * @author		Josh Campbell<josh.campbell@ajillion.com>
 * @link		https://github.com/ajillion/CodeIgniter-jQuery-Ajax
 */
#[AllowDynamicProperties]
class Ajax
{
	function __construct()
	{
		$this->CI =& get_instance();
		$this->CI->load->helper('url');
	}

	private function _is_ajax()
	{
		return $this->CI->input->is_ajax_request();
	}

	private function _allowed_origin()
	{
		$parts = parse_url(base_url());
		$scheme = isset($parts['scheme']) ? $parts['scheme'] : 'http';
		$host = isset($parts['host']) ? $parts['host'] : 'localhost';
		$port = isset($parts['port']) ? ':' . $parts['port'] : '';
		return $scheme . '://' . $host . $port;
	}

	/**
	 * Output ajax
	 *
	 * @param mixed $data The data to encode and output.
	 * @param string $output_type The output encode type. Options 'json', 'xml', 'html', or 'text'. Defaults to 'json'.
	 * @param boolean $require_ajax Reject if this is not called by an xmlhttprequest. Defaults to TRUE.
	 */
	function output_ajax($data = NULL, $output_type = 'json', $require_ajax = TRUE)
	{
		$_output = NULL;
		
		if ($require_ajax === TRUE && ! $this->_is_ajax()) 
		{
			$this->CI->output->set_status_header('403');
			$this->CI->output->set_header("Content-Type: text/plain");
			$_output = 'Invalid Request Origin';
		}
		else
		{
			// Encode data and set headers
			switch ($output_type)
			{
				case 'json':
				default:
					$_output = json_encode($data);
					$this->CI->output->set_header('Content-Type: application/json');
					break;
				
				case 'xml':
					$this->CI->load->helper('encode_xml');
					$_output = array_to_xml($data);
					$this->CI->output->set_header('Content-Type: application/xhtml+xml');
					break;
				
				case 'text':
					$_output = $data;
					$this->CI->output->set_header('Content-Type: text/plain');
					break;
				
				case 'html':
					$_output = $data;
					$this->CI->output->set_header('Content-Type: text/html');
					break;
			}
			
			$this->CI->output->set_status_header('200');
			$this->CI->output->set_header('Cache-Control: no-store, no-cache, must-revalidate');
			$this->CI->output->set_header('Pragma: no-cache');
			$this->CI->output->set_header('Access-Control-Allow-Origin: ' . $this->_allowed_origin());
			$this->CI->output->set_header('Content-Length: '. strlen((string) $_output));
		}
		
		$this->CI->output->set_output($_output);
	}
	
	function non_ajax($alert = TRUE)
	{
		$is_ajax = $this->_is_ajax();
		if ( ! $is_ajax && $alert === TRUE)
		{
			$this->CI =& get_instance();
		
			$this->CI->output->set_status_header('403');
			$this->CI->output->set_header("Content-Type: text/plain");
			$this->CI->output->set_output('Invalid Request Origin');
		}
		return ! $is_ajax;
	}
}

/* End of file Ajax.php */
/* Location: ./app/libraries/Ajax.php */
