<?php
/**
 * Pure-PHP MaxMind DB (.mmdb) binary file reader supporting IPv4 and IPv6.
 *
 * Implements the MaxMind DB File Format Specification v2.0 with zero external
 * dependencies, full bounds checking, and safe error handling.
 *
 * @since      1.1.0
 * @package    Srkp_Role_Based_Admin_Menu
 * @subpackage Srkp_Role_Based_Admin_Menu/includes/ip-security
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Srkp_RBAM_MMDB_Reader {

	/**
	 * Metadata separator bytes ("\xab\xcd\xefMaxMind.com").
	 */
	const METADATA_START_MARKER = "\xab\xcd\xefMaxMind.com";

	/**
	 * Maximum bytes from EOF to scan for metadata marker.
	 */
	const METADATA_MAX_SIZE = 131072; // 128 KB.

	/**
	 * Open file handle.
	 *
	 * @var resource|null
	 */
	private $fh = null;

	/**
	 * Total file size in bytes.
	 *
	 * @var int
	 */
	private $file_size = 0;

	/**
	 * Decoded database metadata.
	 *
	 * @var array
	 */
	private $metadata = array();

	/**
	 * Size of a single search tree node in bytes.
	 *
	 * @var int
	 */
	private $node_byte_size = 0;

	/**
	 * Byte offset where the data section begins.
	 *
	 * @var int
	 */
	private $search_tree_size = 0;

	/**
	 * Byte offset of start of data section (including 16-byte separator).
	 *
	 * @var int
	 */
	private $data_section_start = 0;

	/**
	 * Cached node number where IPv4 addresses begin in an IPv6 tree.
	 *
	 * @var int|null
	 */
	private $ipv4_start = null;

	/**
	 * Constructor.
	 *
	 * @param string $file_path Absolute path to .mmdb file.
	 * @throws RuntimeException If the file cannot be opened or is invalid.
	 */
	public function __construct( $file_path ) {
		if ( ! is_string( $file_path ) || '' === $file_path || ! is_file( $file_path ) || ! is_readable( $file_path ) ) {
			throw new RuntimeException( 'GeoIP database file not found or not readable.' );
		}

		$size = filesize( $file_path );
		if ( false === $size || $size < 32 ) {
			throw new RuntimeException( 'GeoIP database file is empty or corrupted.' );
		}
		$this->file_size = (int) $size;

		$fh = @fopen( $file_path, 'rb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen, WordPress.PHP.NoSilencedErrors.Discouraged
		if ( false === $fh ) {
			throw new RuntimeException( 'Unable to open GeoIP database file.' );
		}
		$this->fh = $fh;

		try {
			$this->read_metadata();
		} catch ( Exception $e ) {
			$this->close();
			throw new RuntimeException( $e->getMessage() );
		}
	}

	/**
	 * Destructor closes file handle.
	 */
	public function __destruct() {
		$this->close();
	}

	/**
	 * Close the open file handle.
	 */
	public function close() {
		if ( is_resource( $this->fh ) ) {
			@fclose( $this->fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose, WordPress.PHP.NoSilencedErrors.Discouraged
			$this->fh = null;
		}
	}

	/**
	 * Get database metadata array.
	 *
	 * @return array
	 */
	public function get_metadata() {
		return $this->metadata;
	}

	/**
	 * Lookup an IPv4 or IPv6 address in the MMDB database.
	 *
	 * @param string $ip_address Normalized IPv4 or IPv6 address.
	 * @return array|null Decoded record array or null if not found.
	 */
	public function get( $ip_address ) {
		if ( ! is_resource( $this->fh ) ) {
			return null;
		}

		$packed = @inet_pton( $ip_address ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( false === $packed ) {
			return null;
		}

		$ip_version = ( 4 === strlen( $packed ) ) ? 4 : 6;
		if ( 6 === $ip_version && 6 !== (int) $this->metadata['ip_version'] ) {
			return null;
		}

		$pointer = $this->find_address_in_tree( $packed );
		if ( 0 === $pointer ) {
			return null;
		}

		$resolved_offset = $pointer - (int) $this->metadata['node_count'] - 16;
		if ( $resolved_offset < 0 ) {
			return null;
		}

		$decoded = $this->decode_at_offset( $this->data_section_start + $resolved_offset, 0 );
		return is_array( $decoded[0] ) ? $decoded[0] : null;
	}

	/**
	 * Locate and decode the metadata map at the end of the MMDB file.
	 *
	 * @throws RuntimeException On invalid/corrupted metadata.
	 */
	private function read_metadata() {
		$read_len = min( $this->file_size, self::METADATA_MAX_SIZE );
		$start    = $this->file_size - $read_len;

		fseek( $this->fh, $start );
		$tail = fread( $this->fh, $read_len );
		if ( false === $tail ) {
			throw new RuntimeException( 'Failed reading GeoIP database metadata.' );
		}

		$marker_pos = strrpos( $tail, self::METADATA_START_MARKER );
		if ( false === $marker_pos ) {
			throw new RuntimeException( 'Invalid MMDB file: metadata marker missing.' );
		}

		$meta_offset = $start + $marker_pos + strlen( self::METADATA_START_MARKER );
		$decoded     = $this->decode_at_offset( $meta_offset, 0, true );

		if ( ! is_array( $decoded[0] ) ) {
			throw new RuntimeException( 'Invalid MMDB metadata format.' );
		}

		$meta = $decoded[0];
		foreach ( array( 'node_count', 'record_size', 'ip_version' ) as $required ) {
			if ( ! isset( $meta[ $required ] ) ) {
				throw new RuntimeException( 'Invalid MMDB metadata: missing ' . $required );
			}
		}

		$record_size = (int) $meta['record_size'];
		if ( ! in_array( $record_size, array( 24, 28, 32 ), true ) ) {
			throw new RuntimeException( 'Unsupported MMDB record size: ' . $record_size );
		}

		$node_count = (int) $meta['node_count'];
		if ( $node_count <= 0 ) {
			throw new RuntimeException( 'Invalid MMDB node count.' );
		}

		$this->metadata           = $meta;
		$this->node_byte_size     = (int) ( ( $record_size * 2 ) / 8 );
		$this->search_tree_size   = $node_count * $this->node_byte_size;
		$this->data_section_start = $this->search_tree_size + 16;

		if ( $this->data_section_start >= $meta_offset ) {
			throw new RuntimeException( 'Corrupted MMDB structure: invalid section offsets.' );
		}
	}

	/**
	 * Walk the binary search tree for the given packed IP address.
	 *
	 * @param string $packed Raw packed IP (4 or 16 bytes).
	 * @return int Data pointer (> node_count) or 0 if not found.
	 */
	private function find_address_in_tree( $packed ) {
		$bit_count  = strlen( $packed ) * 8;
		$node_count = (int) $this->metadata['node_count'];
		$node       = $this->start_node( $bit_count );

		for ( $i = 0; $i < $bit_count; $i++ ) {
			if ( $node >= $node_count ) {
				break;
			}

			$byte_index = $i >> 3;
			$bit_shift  = 7 - ( $i & 7 );
			$bit        = ( ord( $packed[ $byte_index ] ) >> $bit_shift ) & 1;

			$node = $this->read_node( $node, $bit );
		}

		if ( $node === $node_count ) {
			return 0;
		}
		if ( $node > $node_count ) {
			return $node;
		}

		return 0;
	}

	/**
	 * Determine starting node for IPv4 or IPv6 lookup.
	 *
	 * @param int $bit_count 32 for IPv4, 128 for IPv6.
	 * @return int
	 */
	private function start_node( $bit_count ) {
		if ( 6 === (int) $this->metadata['ip_version'] && 32 === $bit_count ) {
			if ( null === $this->ipv4_start ) {
				$node       = 0;
				$node_count = (int) $this->metadata['node_count'];
				for ( $i = 0; $i < 96 && $node < $node_count; $i++ ) {
					$node = $this->read_node( $node, 0 );
				}
				$this->ipv4_start = $node;
			}
			return $this->ipv4_start;
		}

		return 0;
	}

	/**
	 * Read the left (0) or right (1) record from a search tree node.
	 *
	 * @param int $node_number Node index.
	 * @param int $index       0 or 1.
	 * @return int Next node or data pointer.
	 */
	private function read_node( $node_number, $index ) {
		$offset = $node_number * $this->node_byte_size;
		$bytes  = $this->read_bytes( $offset, $this->node_byte_size );

		switch ( (int) $this->metadata['record_size'] ) {
			case 24:
				$slice = substr( $bytes, $index * 3, 3 );
				return unpack( 'N', "\x00" . $slice )[1];

			case 28:
				$middle = ord( $bytes[3] );
				if ( 0 === $index ) {
					$slice = chr( ( $middle & 0xF0 ) >> 4 ) . substr( $bytes, 0, 3 );
				} else {
					$slice = chr( $middle & 0x0F ) . substr( $bytes, 4, 3 );
				}
				return unpack( 'N', $slice )[1];

			case 32:
				$slice = substr( $bytes, $index * 4, 4 );
				return unpack( 'N', $slice )[1];

			default:
				return 0;
		}
	}

	/**
	 * Read exact bytes from file with bounds checking.
	 *
	 * @param int $offset File offset.
	 * @param int $length Number of bytes to read.
	 * @return string
	 * @throws RuntimeException On out-of-bounds or read failure.
	 */
	private function read_bytes( $offset, $length ) {
		if ( 0 === $length ) {
			return '';
		}
		if ( $offset < 0 || $length < 0 || ( $offset + $length ) > $this->file_size ) {
			throw new RuntimeException( 'MMDB read out of bounds.' );
		}

		fseek( $this->fh, $offset );
		$data = fread( $this->fh, $length );
		if ( false === $data || strlen( $data ) !== $length ) {
			throw new RuntimeException( 'MMDB read error.' );
		}
		return $data;
	}

	/**
	 * Decode an MMDB data entry at an absolute file offset.
	 *
	 * @param int  $offset   Absolute file offset.
	 * @param int  $depth    Recursion depth guard.
	 * @param bool $is_meta  True while decoding metadata section.
	 * @return array [ mixed $value, int $next_offset ]
	 * @throws RuntimeException On invalid data or excessive recursion.
	 */
	private function decode_at_offset( $offset, $depth = 0, $is_meta = false ) {
		if ( $depth > 32 ) {
			throw new RuntimeException( 'MMDB max recursion depth exceeded.' );
		}

		$ctrl_byte = ord( $this->read_bytes( $offset, 1 ) );
		$offset++;

		$type = $ctrl_byte >> 5;

		// Pointer (type 1) is encoded specially and ignores size extension.
		if ( 1 === $type ) {
			$pointer_data = $this->decode_pointer( $ctrl_byte, $offset );
			$ptr_offset   = $pointer_data[0];
			$next_offset  = $pointer_data[1];

			$base    = $is_meta ? $this->data_section_start : $this->data_section_start;
			$decoded = $this->decode_at_offset( $base + $ptr_offset, $depth + 1, $is_meta );
			return array( $decoded[0], $next_offset );
		}

		// Extended type (type 0).
		if ( 0 === $type ) {
			$type = 7 + ord( $this->read_bytes( $offset, 1 ) );
			$offset++;
		}

		$size_info = $this->decode_size( $ctrl_byte, $offset );
		$size      = $size_info[0];
		$offset    = $size_info[1];

		switch ( $type ) {
			case 2: // UTF-8 string.
				$val = $this->read_bytes( $offset, $size );
				return array( $val, $offset + $size );

			case 3: // Double (IEEE 754, big-endian, 8 bytes).
				$raw = $this->read_bytes( $offset, 8 );
				$val = unpack( 'E', $raw )[1];
				return array( $val, $offset + 8 );

			case 4: // Bytes.
				$val = $this->read_bytes( $offset, $size );
				return array( $val, $offset + $size );

			case 5: // uint16.
				return array( $this->decode_uint( $offset, $size ), $offset + $size );

			case 6: // uint32.
				return array( $this->decode_uint( $offset, $size ), $offset + $size );

			case 7: // Map.
				$map = array();
				for ( $i = 0; $i < $size; $i++ ) {
					$key_res    = $this->decode_at_offset( $offset, $depth + 1, $is_meta );
					$key        = (string) $key_res[0];
					$offset     = $key_res[1];
					$val_res    = $this->decode_at_offset( $offset, $depth + 1, $is_meta );
					$map[ $key ] = $val_res[0];
					$offset     = $val_res[1];
				}
				return array( $map, $offset );

			case 8: // int32 (signed).
				$val = $this->decode_uint( $offset, $size );
				if ( $size > 0 && 4 === $size && $val >= 0x80000000 ) {
					$val -= 0x100000000;
				}
				return array( $val, $offset + $size );

			case 9: // uint64.
			case 10: // uint128.
				$raw = $this->read_bytes( $offset, $size );
				if ( $size <= 8 && PHP_INT_SIZE >= 8 ) {
					$padded = str_pad( $raw, 8, "\x00", STR_PAD_LEFT );
					$val    = unpack( 'J', $padded )[1];
				} else {
					$val = '0x' . bin2hex( $raw );
				}
				return array( $val, $offset + $size );

			case 11: // Array.
				$arr = array();
				for ( $i = 0; $i < $size; $i++ ) {
					$item_res = $this->decode_at_offset( $offset, $depth + 1, $is_meta );
					$arr[]    = $item_res[0];
					$offset   = $item_res[1];
				}
				return array( $arr, $offset );

			case 14: // Boolean.
				return array( 0 !== $size, $offset );

			case 15: // Float (IEEE 754, big-endian, 4 bytes).
				$raw = $this->read_bytes( $offset, 4 );
				$val = unpack( 'G', $raw )[1];
				return array( $val, $offset + 4 );

			default:
				throw new RuntimeException( 'Unsupported MMDB data type: ' . $type );
		}
	}

	/**
	 * Decode a pointer offset relative to data section start.
	 *
	 * @param int $ctrl_byte Control byte.
	 * @param int $offset    Current file offset (after control byte).
	 * @return array [ int $pointer, int $next_offset ]
	 */
	private function decode_pointer( $ctrl_byte, $offset ) {
		$pointer_size = ( ( $ctrl_byte >> 3 ) & 0x03 );
		$value_bits   = $ctrl_byte & 0x07;

		switch ( $pointer_size ) {
			case 0:
				$b1      = ord( $this->read_bytes( $offset, 1 ) );
				$pointer = ( $value_bits << 8 ) + $b1;
				return array( $pointer, $offset + 1 );

			case 1:
				$raw     = $this->read_bytes( $offset, 2 );
				$pointer = ( ( $value_bits << 16 ) + unpack( 'n', $raw )[1] ) + 2048;
				return array( $pointer, $offset + 2 );

			case 2:
				$raw     = $this->read_bytes( $offset, 3 );
				$pointer = ( ( $value_bits << 24 ) + unpack( 'N', "\x00" . $raw )[1] ) + 526336;
				return array( $pointer, $offset + 3 );

			case 3:
			default:
				$raw     = $this->read_bytes( $offset, 4 );
				$pointer = unpack( 'N', $raw )[1];
				return array( $pointer, $offset + 4 );
		}
	}

	/**
	 * Decode the payload size field following a control byte.
	 *
	 * @param int $ctrl_byte Control byte.
	 * @param int $offset    Current offset (after control/extended-type byte).
	 * @return array [ int $size, int $next_offset ]
	 */
	private function decode_size( $ctrl_byte, $offset ) {
		$size = $ctrl_byte & 0x1F;
		if ( $size < 29 ) {
			return array( $size, $offset );
		}

		if ( 29 === $size ) {
			$extra = ord( $this->read_bytes( $offset, 1 ) );
			return array( 29 + $extra, $offset + 1 );
		}

		if ( 30 === $size ) {
			$raw = $this->read_bytes( $offset, 2 );
			return array( 285 + unpack( 'n', $raw )[1], $offset + 2 );
		}

		// 31 === $size.
		$raw = $this->read_bytes( $offset, 3 );
		return array( 65821 + unpack( 'N', "\x00" . $raw )[1], $offset + 3 );
	}

	/**
	 * Decode an unsigned integer up to 4 bytes.
	 *
	 * @param int $offset Offset.
	 * @param int $size   Byte length (0..4).
	 * @return int
	 */
	private function decode_uint( $offset, $size ) {
		if ( 0 === $size ) {
			return 0;
		}
		$raw    = $this->read_bytes( $offset, $size );
		$padded = str_pad( $raw, 4, "\x00", STR_PAD_LEFT );
		return (int) unpack( 'N', $padded )[1];
	}
}
