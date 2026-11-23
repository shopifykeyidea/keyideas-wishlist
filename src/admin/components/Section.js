/**
 * Settings card: title, optional description and icon, then its rows.
 *
 * With "collapsible" the heading opens and closes the card. The choice is
 * kept per browser (localStorage) under "panelId". The body mounts the first
 * time the card opens, so a closed card loads nothing.
 */
import { Dashicon } from '@wordpress/components';
import { useState } from '@wordpress/element';

const STORAGE_PREFIX = 'kiwl_panel_';

/**
 * Saved open state of a panel.
 *
 * @param {string}  panelId     Panel ID.
 * @param {boolean} defaultOpen Open when nothing is saved.
 * @return {boolean} Open.
 */
function readOpen( panelId, defaultOpen ) {
	try {
		const saved = window.localStorage.getItem( STORAGE_PREFIX + panelId );

		return saved === null ? defaultOpen : saved === '1';
	} catch ( error ) {
		return defaultOpen;
	}
}

/**
 * Save the open state of a panel.
 *
 * @param {string}  panelId Panel ID.
 * @param {boolean} open    Open.
 */
function saveOpen( panelId, open ) {
	try {
		window.localStorage.setItem(
			STORAGE_PREFIX + panelId,
			open ? '1' : '0'
		);
	} catch ( error ) {
		// Storage blocked: the state lasts until the page reloads.
	}
}

/**
 * @param {Object}  props
 * @param {string}  props.title       Title.
 * @param {string}  props.description Text under the title.
 * @param {string}  props.icon        Dashicon name.
 * @param {Object}  props.actions     Buttons on the right of the header.
 * @param {string}  props.className   Extra class.
 * @param {boolean} props.collapsible The heading opens and closes the card.
 * @param {string}  props.panelId     Key the open state is saved under (collapsible only).
 * @param {boolean} props.defaultOpen Open the first time (collapsible only).
 * @param {string}  props.summary     Text under the title while closed, e.g. a few numbers.
 * @param {Object}  props.children    Body.
 */
export default function Section( {
	title,
	description,
	icon,
	actions,
	className = '',
	collapsible = false,
	panelId = '',
	defaultOpen = false,
	summary = '',
	children,
} ) {
	const [ open, setOpen ] = useState( () =>
		collapsible ? readOpen( panelId, defaultOpen ) : true
	);
	const [ mounted, setMounted ] = useState( open );

	const toggle = () => {
		const next = ! open;
		setOpen( next );
		setMounted( true );
		if ( panelId ) {
			saveOpen( panelId, next );
		}
	};

	const bodyId = panelId ? `kiwl-panel-${ panelId }` : undefined;
	const subtitle = ! open && summary ? summary : description;

	const heading = (
		<>
			{ icon && (
				<span className="kiwl-card__icon">
					<Dashicon icon={ icon } />
				</span>
			) }
			<div className="kiwl-card__heading">
				<h2 className="kiwl-card__title">{ title }</h2>
				{ subtitle && (
					<p className="kiwl-card__description">{ subtitle }</p>
				) }
			</div>
		</>
	);

	return (
		<section
			className={ [
				'kiwl-card',
				className,
				collapsible && 'is-collapsible',
				collapsible && ! open && 'is-closed',
			]
				.filter( Boolean )
				.join( ' ' ) }
		>
			<header className="kiwl-card__header">
				{ collapsible ? (
					<button
						type="button"
						className="kiwl-card__toggle"
						aria-expanded={ open }
						aria-controls={ bodyId }
						onClick={ toggle }
					>
						{ heading }
						<Dashicon
							className="kiwl-card__chevron"
							icon="arrow-down-alt2"
						/>
					</button>
				) : (
					heading
				) }
				{ actions && open && (
					<div className="kiwl-card__actions">{ actions }</div>
				) }
			</header>
			{ mounted && (
				<div
					className="kiwl-card__body"
					id={ bodyId }
					hidden={ ! open }
				>
					{ children }
				</div>
			) }
		</section>
	);
}
