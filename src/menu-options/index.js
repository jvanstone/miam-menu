import { registerPlugin } from '@wordpress/plugins';
import { registerBlockType } from '@wordpress/blocks';
import { PluginDocumentSettingPanel } from '@wordpress/editor';
import { useEntityProp } from '@wordpress/core-data';
import {
	SelectControl,
	TextControl,
	TextareaControl,
	ToggleControl,
} from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { InnerBlocks, useBlockProps } from '@wordpress/block-editor';
import menuItemMetadata from '../blocks/menu-item/block.json';

const PRICE_OPTIONS = [
	{ value: 'contact', label: 'Contact us' },
	{ value: 'quoted', label: 'Quoted for guests' },
	{ value: 'person', label: 'Per person' },
	{ value: 'each', label: 'Each' },
];

const SALAD_OPTIONS = [
	{ value: '0', label: 'None' },
	{ value: '1', label: '1 salad' },
	{ value: '2', label: '2 salads' },
];

const MENU_ITEM_TEMPLATE = [
	[ 'core/heading', { level: 3, placeholder: 'Menu item name' } ],
	[
		'core/paragraph',
		{
			className: 'menu-item__description',
			placeholder: 'Description (optional)',
		},
	],
	[
		'core/paragraph',
		{
			className: 'menu-item__price',
			placeholder: 'Price or serving details (optional)',
		},
	],
];

function EditMenuItem() {
	const blockProps = useBlockProps( { className: 'menu-item' } );

	return (
		<div { ...blockProps }>
			<InnerBlocks template={ MENU_ITEM_TEMPLATE } />
		</div>
	);
}

registerBlockType( menuItemMetadata.name, {
	apiVersion: menuItemMetadata.apiVersion,
	title: menuItemMetadata.title,
	category: menuItemMetadata.category,
	icon: menuItemMetadata.icon,
	edit: EditMenuItem,
	save: () => <InnerBlocks.Content />,
	supports: menuItemMetadata.supports,
	textdomain: menuItemMetadata.textdomain,
} );

function MenuOptions() {
	const postType = useSelect(
		( select ) => select( 'core/editor' ).getCurrentPostType(),
		[]
	);
	const [ meta, setMeta ] = useEntityProp( 'postType', 'menus', 'meta' );

	if ( postType !== 'menus' || ! meta ) {
		return null;
	}

	const update = ( key, value ) => setMeta( { ...meta, [ key ]: value } );
	const priceOption = meta.price_options || 'contact';

	return (
		<PluginDocumentSettingPanel
			name="miam-menu-options"
			title="Options du menu"
		>
			<TextareaControl
				label="Menu description"
				value={ meta.menu_description || '' }
				onChange={ ( value ) => update( 'menu_description', value ) }
			/>

			<SelectControl
				label="Price options"
				value={ priceOption }
				options={ PRICE_OPTIONS }
				onChange={ ( value ) => update( 'price_options', value ) }
			/>

			{ priceOption !== 'contact' && (
				<TextControl
					label="Price"
					type="number"
					value={ String( meta.price ?? '' ) }
					onChange={ ( value ) => update( 'price', value ) }
				/>
			) }

			{ 'quoted' === priceOption && (
				<TextControl
					label="Quote for (guests)"
					value={ meta.quote_for || '' }
					onChange={ ( value ) => update( 'quote_for', value ) }
				/>
			) }

			<TextControl
				label="Minimum order"
				type="number"
				value={ String( meta.minimum_order ?? '' ) }
				onChange={ ( value ) => update( 'minimum_order', value ) }
			/>

			<SelectControl
				label="Salads included"
				value={ String( meta.salad_options ?? '0' ) }
				options={ SALAD_OPTIONS }
				onChange={ ( value ) => update( 'salad_options', value ) }
			/>

			<ToggleControl
				label="Comes with bread"
				checked={ String( meta.comes_with_bread ) === '1' }
				onChange={ ( value ) =>
					update( 'comes_with_bread', value ? '1' : '0' )
				}
			/>

			<ToggleControl
				label="Featured menu"
				checked={ String( meta.featured_item ) === '1' }
				onChange={ ( value ) =>
					update( 'featured_item', value ? '1' : '0' )
				}
			/>
		</PluginDocumentSettingPanel>
	);
}

registerPlugin( 'miam-menu-options', { render: MenuOptions } );
