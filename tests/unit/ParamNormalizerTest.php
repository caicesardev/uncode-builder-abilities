<?php

namespace Uncode_Builder_Abilities\Tests;

use Uncode_Builder_Abilities\Param_Normalizer;

final class ParamNormalizerTest extends Test_Case {

	public function test_plain_text_falls_back_only_when_empty(): void {
		$this->assertSame( 'Hero', Param_Normalizer::plain_text_or( '<b>Hero</b>', 'General' ) );
		$this->assertSame( 'General', Param_Normalizer::plain_text_or( '<b> </b>', 'General' ) );
	}

	public function test_reads_every_wpbakery_option_format(): void {
		$this->assertSame(
			array(
				array( 'value' => 'accent', 'label' => 'Accent' ),
				array( 'value' => 'h1', 'label' => 'Heading 1' ),
				array( 'value' => 'plain', 'label' => 'plain' ),
			),
			Param_Normalizer::options_from_value(
				array(
					array( 'accent', 'Accent' ),
					'Heading 1' => 'h1',
					'plain',
				)
			)
		);
	}

	public function test_normalizes_the_heading_schema(): void {
		$params = ( new Param_Normalizer() )->normalize_all( \WPBMap::$map['vc_custom_heading']['params'], false );
		$byname = array_column( $params, null, 'name' );

		$this->assertSame( 'html', $byname['content']['kind'] );
		$this->assertSame( 'select', $byname['heading_semantic']['kind'] );
		$this->assertSame( 'h2', $byname['heading_semantic']['default'] );
		$this->assertSame( array( 'h1', 'h2', 'h3' ), array_column( $byname['heading_semantic']['options'], 'value' ) );
		$this->assertSame(
			array(
				'param' => 'heading_semantic',
				'in'    => array( 'h1', 'h2' ),
			),
			$byname['text_size']['visible_when']
		);
		$this->assertSame( 'checkbox', $byname['uppercase']['kind'] );
		$this->assertSame( 'General', $byname['uppercase']['group'] );
	}

	public function test_toggles_are_checkboxes_with_a_single_value(): void {
		$options = array();
		foreach ( array( null, 'mention', array( 1, 0 ), array( 'Yes' => 'yes' ) ) as $value ) {
			$options[] = array_column( $this->normalize( array_filter( array( 'type' => 'toggle', 'value' => $value ) ) )['options'], 'value' );
		}

		$this->assertSame( 'checkbox', $this->normalize( array( 'type' => 'toggle' ) )['kind'] );
		$this->assertSame( array( array( 'true' ), array( 'mention' ), array( '1' ), array( 'yes' ) ), $options );
	}

	public function test_ranges_are_numbers_bounded_by_their_settings(): void {
		$range = $this->normalize(
			array(
				'type'     => 'range',
				'value'    => 100,
				'settings' => array(
					'min'  => 1,
					'max'  => 100,
					'step' => 1,
					'unit' => '%',
				),
			)
		);

		$this->assertSame( array( 'number', '100', 1, 100, 1 ), array( $range['kind'], $range['default'], $range['min'], $range['max'], $range['step'] ) );
	}

	public function test_both_link_types_are_links(): void {
		$this->assertSame( 'link', $this->normalize( array( 'type' => 'link' ) )['kind'] );
		$this->assertSame( 'link', $this->normalize( array( 'type' => 'vc_link' ) )['kind'] );
	}

	private function normalize( array $param ): array {
		return ( new Param_Normalizer() )->normalize_all( array( array_merge( array( 'param_name' => 'value' ), $param ) ), false )[0];
	}

	public function test_unknown_types_are_reported_as_unknown(): void {
		$params = ( new Param_Normalizer() )->normalize_all( \WPBMap::$map['vc_row']['params'], false );

		$this->assertSame( 'unknown', array_column( $params, 'kind', 'name' )['top_padding'] );
	}
}
