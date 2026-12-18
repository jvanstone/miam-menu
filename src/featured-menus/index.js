import { registerBlockType } from '@wordpress/blocks';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	Disabled,
	PanelBody,
	Placeholder,
	RangeControl,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';
import { __ } from '@wordpress/i18n';
import metadata from '../blocks/featured-menus/block.json';

const DEFAULT_COUNT = 3;

function EmptyPreview() {
	return (
		<Placeholder
			icon="star-filled"
			label={ __( 'Featured menus', 'miam-menu' ) }
		>
			{ __(
				'No menus to show yet. Publish a menu (and mark it as featured if the option is on).',
				'miam-menu'
			) }
		</Placeholder>
	);
}

function Edit( { attributes, setAttributes } ) {
	const { featured, count, title } = attributes;
	const blockProps = useBlockProps();

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Settings', 'miam-menu' ) }>
					<ToggleControl
						label={ __( 'Featured menus only', 'miam-menu' ) }
						checked={ !! featured }
						onChange={ ( value ) =>
							setAttributes( { featured: value } )
						}
					/>
					<RangeControl
						label={ __( 'Number of menus', 'miam-menu' ) }
						value={ count }
						min={ 1 }
						max={ 12 }
						onChange={ ( value ) =>
							setAttributes( { count: value ?? DEFAULT_COUNT } )
						}
					/>
					<TextControl
						label={ __( 'Heading', 'miam-menu' ) }
						help={ __(
							'Leave empty to use the automatic heading. On a single menu page the front end shows related menus.',
							'miam-menu'
						) }
						value={ title }
						onChange={ ( value ) =>
							setAttributes( { title: value } )
						}
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				<Disabled>
					<ServerSideRender
						block={ metadata.name }
						attributes={ attributes }
						EmptyResponsePlaceholder={ EmptyPreview }
					/>
				</Disabled>
			</div>
		</>
	);
}

registerBlockType( metadata.name, {
	edit: Edit,
	save: () => null,
} );
