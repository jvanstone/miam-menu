import { registerBlockType } from '@wordpress/blocks';
import { useBlockProps } from '@wordpress/block-editor';
import { Disabled, Placeholder } from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';
import { __ } from '@wordpress/i18n';
import metadata from '../blocks/menu-details/block.json';

const MENU_POST_TYPES = [ 'menus', 'menu' ];

function DetailsPlaceholder() {
	return (
		<Placeholder
			icon="food"
			label={ __( 'Menu details', 'miam-menu' ) }
		>
			{ __(
				'Description, price, minimum order, salads and bread options for each menu appear here on the site.',
				'miam-menu'
			) }
		</Placeholder>
	);
}

function Edit( { context } ) {
	const { postId, postType } = context;
	const blockProps = useBlockProps();
	const isMenu = !! postId && MENU_POST_TYPES.includes( postType );

	return (
		<div { ...blockProps }>
			{ isMenu ? (
				<Disabled>
					<ServerSideRender
						block={ metadata.name }
						urlQueryArgs={ { post_id: postId } }
						EmptyResponsePlaceholder={ DetailsPlaceholder }
					/>
				</Disabled>
			) : (
				<DetailsPlaceholder />
			) }
		</div>
	);
}

registerBlockType( metadata.name, {
	edit: Edit,
	save: () => null,
} );
