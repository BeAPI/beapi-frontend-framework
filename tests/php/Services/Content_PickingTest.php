<?php

use BEA\Theme\Framework\Framework;
use BEA\Theme\Framework\Services\Content_Picking;

class Content_PickingTest extends WP_UnitTestCase {

	private const DYNAMIC_WRAPPER = 'class="wp-block-beapi-dynamic-block block"';

	private const MANUAL_WRAPPER = 'class="wp-block-beapi-manual-block block"';

	public function test_get_service_name(): void {
		$this->assertSame( 'content-picking', ( new Content_Picking() )->get_service_name() );
	}

	public function test_service_is_booted_by_the_theme(): void {
		$service = Framework::get_container()->get_service( 'content-picking' );

		$this->assertInstanceOf( Content_Picking::class, $service );
		$this->assertSame( 10, has_filter( 'block_type_metadata', [ $service, 'set_block_metadata' ] ) );

		foreach ( [ 'dynamic_block', 'manual_block' ] as $block ) {
			$this->assertSame( 10, has_filter( 'beapi/' . $block . '/classnames', [ $service, 'set_block_classnames' ] ) );
			$this->assertSame( 10, has_filter( 'beapi/' . $block . '/template_slug', [ $service, 'set_block_template_slug' ] ) );
		}

		$this->assertSame( 'components/gutenberg/content-picking-block', apply_filters( 'beapi/manual_block/template_slug', '' ) );
	}

	public function test_set_block_metadata_dynamic_block(): void {
		$metadata = ( new Content_Picking() )->set_block_metadata(
			[
				'name'     => 'beapi/dynamic-block',
				'supports' => [
					'html'         => false,
					'dynamicBlock' => [ 'keep' => true ],
				],
			]
		);

		$this->assertFalse( $metadata['supports']['html'] );
		$this->assertTrue( $metadata['supports']['dynamicBlock']['keep'] );
		$this->assertTrue( $metadata['supports']['dynamicBlock']['taxonomies'] );
		$this->assertSame( [ 'post' ], $metadata['supports']['dynamicBlock']['postTypes'] );
		$this->assertSame( [ 'grid', 'list', 'megamenu' ], array_column( $metadata['supports']['dynamicBlock']['displayMode'], 'name' ) );
	}

	public function test_set_block_metadata_manual_block_has_no_taxonomies(): void {
		$metadata = ( new Content_Picking() )->set_block_metadata( [ 'name' => 'beapi/manual-block' ] );

		$this->assertSame( [ 'postTypes', 'displayMode' ], array_keys( $metadata['supports']['manualBlock'] ) );
	}

	public function test_set_block_metadata_ignores_other_blocks(): void {
		$service = new Content_Picking();

		$this->assertSame( [ 'name' => 'core/paragraph' ], $service->set_block_metadata( [ 'name' => 'core/paragraph' ] ) );
		$this->assertSame( [], $service->set_block_metadata( [] ) );
	}

	/**
	 * @dataProvider data_block_classnames
	 */
	public function test_set_block_classnames( array $attributes, array $expected ): void {
		$this->assertSame( $expected, ( new Content_Picking() )->set_block_classnames( [ 'custom' ], [], $attributes ) );
	}

	public function data_block_classnames(): array {
		return [
			'default wide' => [ [], [ 'custom', 'block', 'block--content-picking', 'alignwide' ] ],
			'full'         => [ [ 'align' => 'full' ], [ 'custom', 'block', 'block--content-picking', 'alignfull' ] ],
			'no align'     => [ [ 'align' => '' ], [ 'custom', 'block', 'block--content-picking' ] ],
			'unsupported'  => [ [ 'align' => 'left' ], [ 'custom', 'block', 'block--content-picking' ] ],
		];
	}

	private function render( array $attributes, string $wrapper, ?WP_Query $query, bool $is_preview = false ): string {
		ob_start();
		get_template_part(
			'components/gutenberg/content-picking-block',
			null,
			[
				'block_attributes'         => $attributes,
				'block_wrapper_attributes' => $wrapper,
				'block_query'              => $query,
				'is_preview'               => $is_preview,
			]
		);

		return (string) ob_get_clean();
	}

	private function query_posts(): WP_Query {
		self::factory()->post->create( [ 'post_title' => 'First post' ] );

		return new WP_Query( [ 'post_type' => 'post' ] );
	}

	public function test_template_grid_with_title_and_link(): void {
		$markup = $this->render(
			[
				'blockTitle'   => 'Latest',
				'headingLevel' => 2,
				'perLine'      => 9,
				'blockLink'    => [ 'url' => 'https://localhost.dev/news' ],
			],
			self::DYNAMIC_WRAPPER,
			$this->query_posts()
		);

		$this->assertStringContainsString( '<div ' . self::DYNAMIC_WRAPPER . ' data-type="dynamic" data-layout="" data-post-type="post">', $markup );
		// perLine is clamped to 6 columns.
		$this->assertStringContainsString( 'data-grid="6" style="--grid-columns: 6"', $markup );
		$this->assertStringContainsString( '<h2 class="wp-block-heading is-style-h2">Latest</h2>', $markup );
		// Cards come one level below the block title.
		$this->assertStringContainsString( '<h3 class="crd__title">', $markup );
		$this->assertStringContainsString( 'First post', $markup );
		$this->assertStringContainsString( 'href="https://localhost.dev/news"', $markup );
		$this->assertStringContainsString( 'See more', $markup );
	}

	public function test_template_list_without_title(): void {
		$markup = $this->render(
			[
				'displayMode'  => 'list',
				'headingLevel' => 9,
			],
			self::MANUAL_WRAPPER,
			$this->query_posts()
		);

		$this->assertStringContainsString( 'data-type="manual" data-layout="list"', $markup );
		$this->assertStringContainsString( 'data-list', $markup );
		$this->assertStringNotContainsString( 'block--content-picking__header', $markup );
		$this->assertStringNotContainsString( 'block--content-picking__footer', $markup );
		// Without a title, cards take the chosen level, clamped to 6.
		$this->assertStringContainsString( '<h6 class="crd__title">', $markup );
	}

	public function test_template_megamenu_cards_are_not_headings(): void {
		$markup = $this->render(
			[
				'displayMode' => 'megamenu',
				'blockTitle'  => 'Ignored',
			],
			self::DYNAMIC_WRAPPER,
			$this->query_posts()
		);

		$this->assertStringContainsString( '<p role="heading" aria-level="3" class="crd__title">', $markup );
		$this->assertStringNotContainsString( 'Ignored', $markup );
		$this->assertStringNotContainsString( '<h3', $markup );
	}

	public function test_template_without_posts(): void {
		$query = new WP_Query( [ 'post_type' => 'post' ] );

		$this->assertStringNotContainsString( 'No results found.', $this->render( [], self::DYNAMIC_WRAPPER, $query ) );
		$this->assertStringContainsString( 'No results found.', $this->render( [], self::DYNAMIC_WRAPPER, $query, true ) );
		$this->assertStringNotContainsString( 'block--content-picking__inner', $this->render( [], self::DYNAMIC_WRAPPER, null, true ) );
	}
}
