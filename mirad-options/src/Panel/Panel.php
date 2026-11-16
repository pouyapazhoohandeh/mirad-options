<?php
/**
 * A single settings panel instance.
 *
 * @package Mirad\Options
 */

namespace Mirad\Options\Panel;

use Mirad\Options\Fields\AbstractField;
use Mirad\Options\Storage\OptionStorage;
use Mirad\Options\Storage\StorageInterface;
use Mirad\Options\View\Renderer;

defined( 'ABSPATH' ) || exit;

/**
 * Config driven panel: sections, fields, menu and storage.
 */
final class Panel {

	/**
	 * Panel id.
	 */
	private string $id;

	/**
	 * Normalized args.
	 *
	 * @var array<string, mixed>
	 */
	private array $args;

	/**
	 * Sections.
	 *
	 * @var Section[]
	 */
	private array $sections = array();

	/**
	 * Data fields keyed by id.
	 *
	 * @var array<string, AbstractField>
	 */
	private array $data_fields = array();

	/**
	 * Every field, in declaration order.
	 *
	 * @var AbstractField[]
	 */
	private array $all_fields = array();

	/**
	 * Storage adapter.
	 */
	private StorageInterface $storage;

	/**
	 * Admin page hook suffix.
	 */
	private ?string $hook_suffix = null;

	/**
	 * Constructor.
	 *
	 * @param string               $id   Panel id.
	 * @param array<string, mixed> $args Panel args.
	 */
	public function __construct( string $id, array $args ) {
		$this->id = sanitize_key( $id );

		$defaults = array(
			'menu'     => array(
				'type'       => 'menu',
				'parent'     => null,
				'title'      => '',
				'menu_title' => '',
				'icon'       => 'dashicons-admin-generic',
				'position'   => null,
				'capability' => 'manage_options',
			),
			'header'   => array(
				'title'    => '',
				'subtitle' => '',
				'logo'     => '',
				'version'  => '',
				'badges'   => array(),
				'actions'  => array(),
			),
			'footer'   => array(
				'text' => '',
				'url'  => '',
			),
			'storage'  => array(
				'option_name' => $this->id,
				'autoload'    => false,
				'scope'       => 'site',
			),
			'i18n'     => array(
				'text_domain' => 'mirad-options',
			),
			'sections' => array(),
			'ui'       => array(
				'glass' => true,
				'theme' => 'auto',
			),
		);

		$args = array_merge( $defaults, $args );

		foreach ( array( 'menu', 'header', 'footer', 'storage', 'i18n', 'ui' ) as $key ) {
			$args[ $key ] = array_merge( $defaults[ $key ], isset( $args[ $key ] ) && is_array( $args[ $key ] ) ? $args[ $key ] : array() );
		}

		$this->args = $args;

		$this->build_sections();
		$this->storage = $this->make_storage();
	}

	/**
	 * Build sections and flatten fields.
	 */
	private function build_sections(): void {
		$sections = isset( $this->args['sections'] ) && is_array( $this->args['sections'] ) ? $this->args['sections'] : array();
		$seen     = array();

		foreach ( $sections as $index => $section_args ) {
			if ( ! is_array( $section_args ) ) {
				continue;
			}

			$section_id = isset( $section_args['id'] ) ? sanitize_key( (string) $section_args['id'] ) : 'section-' . (int) $index;

			if ( '' === $section_id || isset( $seen[ $section_id ] ) ) {
				continue;
			}

			$seen[ $section_id ] = true;
			$section             = new Section( $section_id, $section_args );

			$this->sections[] = $section;

			foreach ( $section->fields() as $field ) {
				$this->all_fields[] = $field;

				if ( ! $field->is_data_field() || '' === $field->id() ) {
					continue;
				}

				if ( isset( $this->data_fields[ $field->id() ] ) ) {
					continue;
				}

				$this->data_fields[ $field->id() ] = $field;
			}
		}
	}

	/**
	 * Instantiate the configured storage adapter.
	 */
	private function make_storage(): StorageInterface {
		$storage_args = isset( $this->args['storage'] ) && is_array( $this->args['storage'] ) ? $this->args['storage'] : array();
		$adapter      = $storage_args['adapter'] ?? '';

		if ( is_string( $adapter ) && class_exists( $adapter ) && is_subclass_of( $adapter, StorageInterface::class ) ) {
			return new $adapter( $storage_args, $this->id );
		}

		return new OptionStorage( $storage_args, $this->id );
	}

	/**
	 * Panel id.
	 */
	public function id(): string {
		return $this->id;
	}

	/**
	 * Panel args.
	 *
	 * @return array<string, mixed>
	 */
	public function args(): array {
		return $this->args;
	}

	/**
	 * Panel sections.
	 *
	 * @return Section[]
	 */
	public function sections(): array {
		return $this->sections;
	}

	/**
	 * Data fields keyed by id.
	 *
	 * @return array<string, AbstractField>
	 */
	public function data_fields(): array {
		return $this->data_fields;
	}

	/**
	 * Every field.
	 *
	 * @return AbstractField[]
	 */
	public function all_fields(): array {
		return $this->all_fields;
	}

	/**
	 * Storage adapter.
	 */
	public function storage(): StorageInterface {
		return $this->storage;
	}

	/**
	 * Required capability.
	 */
	public function capability(): string {
		$capability = isset( $this->args['menu']['capability'] ) ? (string) $this->args['menu']['capability'] : 'manage_options';

		return (string) apply_filters( 'mirad_options/capability', $capability, $this->id );
	}

	/**
	 * Menu slug.
	 */
	public function slug(): string {
		$slug = isset( $this->args['menu']['slug'] ) && is_string( $this->args['menu']['slug'] ) ? $this->args['menu']['slug'] : '';

		return '' !== $slug ? sanitize_key( $slug ) : 'mirad-options-' . $this->id;
	}

	/**
	 * Menu url.
	 */
	public function menu_url(): string {
		return admin_url( 'admin.php?page=' . $this->slug() );
	}

	/**
	 * Hook suffix of the registered admin page.
	 */
	public function hook_suffix(): ?string {
		return $this->hook_suffix;
	}

	/**
	 * Register the admin menu entry.
	 */
	public function register_menu(): void {
		$menu       = $this->args['menu'];
		$type       = isset( $menu['type'] ) ? (string) $menu['type'] : 'menu';
		$slug       = $this->slug();
		$page_title = (string) ( $menu['title'] ?? '' );
		$header     = $this->args['header'];

		if ( '' === $page_title ) {
			$page_title = (string) ( $header['title'] ?? $this->id );
		}

		$menu_title = (string) ( $menu['menu_title'] ?? '' );
		$menu_title = '' !== $menu_title ? $menu_title : $page_title;
		$capability = $this->capability();
		$callback   = array( $this, 'render_page' );

		switch ( $type ) {
			case 'options-page':
				$hook = add_options_page( $page_title, $menu_title, $capability, $slug, $callback );
				break;

			case 'submenu':
				$parent = isset( $menu['parent'] ) && is_string( $menu['parent'] ) && '' !== $menu['parent'] ? $menu['parent'] : 'options-general.php';
				$hook   = add_submenu_page( $parent, $page_title, $menu_title, $capability, $slug, $callback );
				break;

			default:
				$icon     = isset( $menu['icon'] ) ? (string) $menu['icon'] : 'dashicons-admin-generic';
				$position = isset( $menu['position'] ) && is_numeric( $menu['position'] ) ? (int) $menu['position'] : null;
				$hook     = add_menu_page( $page_title, $menu_title, $capability, $slug, $callback, $icon, $position );
				break;
		}

		$this->hook_suffix = is_string( $hook ) ? $hook : null;
	}

	/**
	 * Render the panel page.
	 */
	public function render_page(): void {
		if ( ! current_user_can( $this->capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'mirad-options' ) );
		}

		echo Renderer::render( $this ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escapes internally.
	}

	/**
	 * Get every value with defaults merged in.
	 *
	 * @return array<string, mixed>
	 */
	public function get_values(): array {
		$stored = $this->storage->get_all( $this->id );
		$values = array();

		foreach ( $this->data_fields as $field_id => $field ) {
			$value = array_key_exists( $field_id, $stored ) ? $stored[ $field_id ] : $field->arg( 'default' );

			$values[ $field_id ] = apply_filters( 'mirad_options/field_value', $value, $field_id, $this->id );
		}

		return $values;
	}

	/**
	 * Get a single value.
	 *
	 * @param string $key     Field id.
	 * @param mixed  $default Fallback when the key is unknown.
	 *
	 * @return mixed
	 */
	public function get( string $key, $default = null ) {
		$stored = $this->storage->get_all( $this->id );

		if ( array_key_exists( $key, $stored ) ) {
			$value = $stored[ $key ];
		} elseif ( isset( $this->data_fields[ $key ] ) ) {
			$value = $this->data_fields[ $key ]->arg( 'default' );
		} else {
			$value = $default;
		}

		return apply_filters( 'mirad_options/field_value', $value, $key, $this->id );
	}

	/**
	 * Schema for the JS layer.
	 *
	 * @return array<string, mixed>
	 */
	public function to_js(): array {
		$fields = array();

		foreach ( $this->data_fields as $field_id => $field ) {
			$fields[ $field_id ] = $field->to_js();
		}

		return array(
			'id'     => $this->id,
			'fields' => $fields,
		);
	}
}
