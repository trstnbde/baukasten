/**
 * OwnPremises New Tab Page - the favourites manager.
 *
 * A tree of the bar and its groups on the left, the entries of the chosen
 * level on the right, like the favourites manager of a browser. The script
 * holds the bar as a model, draws both sides from it, and writes it into
 * hidden fields when the form is submitted; what the server prints into those
 * fields is what a save without the script would keep.
 *
 * Rows are sorted by dragging (jQuery UI Sortable, shipped with WordPress; its
 * touch support makes it work on a phone) or with the arrow keys on the
 * handle. A row dropped on a group in the tree moves into it.
 */
( function () {
	'use strict';

	var root = document.querySelector( '[data-ownpremises-new-tab-favorites]' );

	if ( ! root ) {
		return;
	}

	var $ = window.jQuery;
	var data = JSON.parse( root.querySelector( 'script[data-data]' ).textContent );
	var t = data.i18n;
	var limits = data.limits;
	var treeElement = root.querySelector( '[data-tree]' );
	var listElement = root.querySelector( '[data-list]' );
	var headingElement = root.querySelector( '[data-heading]' );
	var emptyElement = root.querySelector( '[data-empty]' );
	var statusElement = root.querySelector( '[data-status]' );
	var selectionElement = root.querySelector( '[data-selection]' );
	var selectionCount = root.querySelector( '[data-selection-count]' );
	var moveSelect = root.querySelector( '[data-move]' );
	var menuElement = root.querySelector( '[data-menu]' );
	var unsavedElement = root.querySelector( '[data-unsaved]' );
	var serialized = root.querySelector( '[data-serialized]' );
	var linkDialog = document.querySelector( '[data-dialog="link"]' );
	var groupDialog = document.querySelector( '[data-dialog="group"]' );

	var sequence = 0;
	var bar = data.bar;
	var folder = null; // The open group, or null for the bar itself.
	var selected = {};
	var dirty = false;
	var iconFrame = null;

	var newKey = function () {
		sequence += 1;

		return 'k' + sequence;
	};

	var tag = function ( name, className, attributes ) {
		var node = document.createElement( name );

		if ( className ) {
			node.className = className;
		}

		Object.keys( attributes || {} ).forEach( function ( key ) {
			node.setAttribute( key, attributes[ key ] );
		} );

		return node;
	};

	var format = function ( template, values ) {
		var index = 0;

		return String( template ).replace( /%(\d+\$)?[ds]/g, function ( match, position ) {
			var value = position ? values[ parseInt( position, 10 ) - 1 ] : values[ index++ ];

			return value === undefined ? '' : value;
		} );
	};

	bar.forEach( function ( entry ) {
		entry._k = newKey();

		( entry.links || [] ).forEach( function ( link ) {
			link._k = newKey();
		} );
	} );

	/* ---------------------------------------------------------------- model */

	var items = function () {
		return folder ? folder.links : bar;
	};

	var groups = function () {
		return bar.filter( function ( entry ) {
			return entry.type === 'group';
		} );
	};

	var countLinks = function () {
		var total = 0;

		bar.forEach( function ( entry ) {
			if ( entry.type === 'link' ) {
				total += 1;
			} else if ( entry.type === 'group' ) {
				entry.links.forEach( function ( link ) {
					total += link.type === 'link' ? 1 : 0;
				} );
			}
		} );

		return total;
	};

	var countSeparators = function () {
		var total = 0;

		bar.forEach( function ( entry ) {
			if ( entry.type === 'separator' ) {
				total += 1;
			} else if ( entry.type === 'group' ) {
				entry.links.forEach( function ( link ) {
					total += link.type === 'separator' ? 1 : 0;
				} );
			}
		} );

		return total;
	};

	var find = function ( key ) {
		var found = null;

		bar.forEach( function ( entry ) {
			if ( entry._k === key ) {
				found = { entry: entry, list: bar };
			}

			( entry.links || [] ).forEach( function ( link ) {
				if ( link._k === key ) {
					found = { entry: link, list: entry.links };
				}
			} );
		} );

		return found;
	};

	var label = function ( entry ) {
		if ( entry.type === 'separator' ) {
			return t.separator;
		}

		if ( entry.type === 'group' ) {
			return entry.name || t.groupDefault;
		}

		if ( entry.title ) {
			return entry.title;
		}

		return entry.url.replace( /^https?:\/\//i, '' ).replace( /\/.*$/, '' );
	};

	var touched = function () {
		dirty = true;
		unsavedElement.hidden = false;
	};

	/* -------------------------------------------------------------- drawing */

	var letterIcon = function ( entry ) {
		var host = label( entry );
		var hue = 0;
		var icon = tag( 'span', 'ownpremises-new-tab-fav__letter', { 'aria-hidden': 'true' } );

		for ( var i = 0; i < host.length; i++ ) {
			hue = ( hue * 31 + host.charCodeAt( i ) ) % 360;
		}

		icon.style.background = 'hsl(' + hue + ',55%,42%)';
		icon.textContent = host.charAt( 0 ).toUpperCase();

		return icon;
	};

	var iconFor = function ( entry ) {
		if ( entry.type === 'group' ) {
			if ( entry.iconUrl ) {
				var image = tag( 'img', 'ownpremises-new-tab-fav__icon', { alt: '', width: '20', height: '20' } );

				image.src = entry.iconUrl;

				return image;
			}

			return tag( 'span', 'ownpremises-new-tab-folder', { 'aria-hidden': 'true' } );
		}

		if ( entry.favicon ) {
			var favicon = tag( 'img', 'ownpremises-new-tab-fav__icon', { alt: '', width: '20', height: '20' } );

			favicon.src = entry.favicon;

			return favicon;
		}

		return letterIcon( entry );
	};

	var button = function ( act, text, className, extra ) {
		var node = tag( 'button', className || 'button-link', Object.assign( { type: 'button', 'data-act': act, 'aria-label': text, title: text }, extra || {} ) );

		return node;
	};

	var countText = function ( group ) {
		var n = group.links.filter( function ( link ) {
			return link.type === 'link';
		} ).length;

		return n === 1 ? t.oneLink : format( t.links, [ n ] );
	};

	var drawTree = function () {
		treeElement.textContent = '';

		var list = tag( 'ul', 'ownpremises-new-tab-fav__tree-list', { role: 'tree' } );
		var node = function ( group ) {
			var item = tag( 'li', '', { role: 'treeitem', 'aria-selected': ( folder === group ) ? 'true' : 'false' } );
			var link = tag( 'button', 'ownpremises-new-tab-fav__node' + ( folder === group ? ' is-current' : '' ), { type: 'button', 'data-folder': group ? group._k : '' } );
			var name = tag( 'span', 'ownpremises-new-tab-fav__node-name' );

			if ( group ) {
				link.appendChild( iconFor( group ) );
				name.textContent = label( group );
			} else {
				link.appendChild( tag( 'span', 'dashicons dashicons-star-filled', { 'aria-hidden': 'true' } ) );
				name.textContent = t.bar;
			}

			link.appendChild( name );
			item.appendChild( link );

			return item;
		};

		var rootItem = node( null );
		var sub = tag( 'ul', '', { role: 'group' } );

		groups().forEach( function ( group ) {
			sub.appendChild( node( group ) );
		} );

		rootItem.appendChild( sub );
		list.appendChild( rootItem );
		treeElement.appendChild( list );
	};

	var drawRow = function ( entry ) {
		var row = tag( 'li', 'ownpremises-new-tab-fav__row is-' + entry.type + ( selected[ entry._k ] ? ' is-selected' : '' ) );
		var name = label( entry );
		var check = tag( 'input', 'ownpremises-new-tab-fav__check', { type: 'checkbox', 'aria-label': format( t.select, [ name ] ) } );
		var text = tag( 'span', 'ownpremises-new-tab-fav__text' );

		row.setAttribute( 'data-key', entry._k );
		check.checked = !! selected[ entry._k ];

		row.appendChild( tag( 'button', 'ownpremises-new-tab-fav__handle dashicons dashicons-menu', { type: 'button', 'aria-label': t.drag, title: t.drag, 'aria-keyshortcuts': 'ArrowUp ArrowDown' } ) );
		row.appendChild( check );

		if ( entry.type === 'separator' ) {
			text.appendChild( tag( 'span', 'ownpremises-new-tab-fav__line', { 'aria-hidden': 'true' } ) );
			text.appendChild( tag( 'span', 'ownpremises-new-tab-fav__line-label', {} ) ).textContent = t.separator;
			row.appendChild( text );
			row.appendChild( button( 'delete', t.delete ) ).appendChild( tag( 'span', 'dashicons dashicons-no-alt', { 'aria-hidden': 'true' } ) );

			return row;
		}

		row.appendChild( iconFor( entry ) );

		if ( entry.type === 'group' ) {
			var open = tag( 'button', 'button-link ownpremises-new-tab-fav__title', { type: 'button', 'data-act': 'open', title: format( t.open, [ name ] ) } );

			open.textContent = name;
			text.appendChild( open );
			text.appendChild( tag( 'span', 'ownpremises-new-tab-fav__url', {} ) ).textContent = countText( entry );
		} else {
			text.appendChild( tag( 'span', 'ownpremises-new-tab-fav__title' + ( entry.title ? '' : ' is-pending' ), { title: entry.title ? '' : t.titleLater } ) ).textContent = name;
			text.appendChild( tag( 'span', 'ownpremises-new-tab-fav__url', {} ) ).textContent = entry.url;
		}

		row.appendChild( text );
		row.appendChild( button( 'edit', t.edit ) ).appendChild( tag( 'span', 'dashicons dashicons-edit', { 'aria-hidden': 'true' } ) );
		row.appendChild( button( 'delete', entry.type === 'group' ? t.deleteGroup : t.delete ) ).appendChild( tag( 'span', 'dashicons dashicons-no-alt', { 'aria-hidden': 'true' } ) );

		return row;
	};

	var drawStatus = function () {
		statusElement.textContent = format( t.status, [ countLinks(), limits.links, groups().length, limits.groups, countSeparators(), limits.separators ] );

		var list = items();
		var last = list.length ? list[ list.length - 1 ] : null;

		root.querySelector( '[data-act="add-link"]' ).disabled = countLinks() >= limits.links;
		root.querySelector( '[data-act="add-group"]' ).disabled = !! folder || groups().length >= limits.groups;
		root.querySelector( '[data-act="add-separator"]' ).disabled = countSeparators() >= limits.separators || ! last || last.type === 'separator';
	};

	var drawSelection = function () {
		var keys = Object.keys( selected );
		var hasGroup = keys.some( function ( key ) {
			var found = find( key );

			return found && found.entry.type === 'group';
		} );

		selectionElement.hidden = keys.length === 0;
		selectionCount.textContent = format( t.selected, [ keys.length ] );

		moveSelect.textContent = '';
		moveSelect.appendChild( new Option( t.moveTo, '' ) );

		if ( folder ) {
			moveSelect.appendChild( new Option( t.bar, '*' ) );
		}

		groups().forEach( function ( group ) {
			if ( group !== folder ) {
				moveSelect.appendChild( new Option( label( group ), group._k ) );
			}
		} );

		moveSelect.disabled = hasGroup;
	};

	var draw = function () {
		var list = items();

		drawTree();

		headingElement.textContent = folder ? label( folder ) : t.bar;
		listElement.textContent = '';

		list.forEach( function ( entry ) {
			listElement.appendChild( drawRow( entry ) );
		} );

		emptyElement.hidden = list.length > 0;
		emptyElement.textContent = folder ? t.emptyGroup : t.emptyBar;

		if ( $ && $.fn.sortable ) {
			$( listElement ).sortable( 'refresh' );
		}

		drawStatus();
		drawSelection();
	};

	/* ---------------------------------------------------------- operations */

	var remove = function ( entry ) {
		var found = find( entry._k );

		if ( ! found ) {
			return;
		}

		var index = found.list.indexOf( entry );

		found.list.splice( index, 1 );
		delete selected[ entry._k ];

		if ( entry.type === 'group' ) {
			// The group goes, its links stay: they take its place in the bar.
			Array.prototype.splice.apply( bar, [ index, 0 ].concat( entry.links ) );

			if ( folder === entry ) {
				folder = null;
			}
		}
	};

	var moveTo = function ( keys, target ) {
		var list = target ? target.links : bar;

		keys.forEach( function ( key ) {
			var found = find( key );

			if ( ! found || found.entry.type === 'group' || found.list === list ) {
				return;
			}

			found.list.splice( found.list.indexOf( found.entry ), 1 );
			list.push( found.entry );
			delete selected[ key ];
		} );

		touched();
		draw();
	};

	/* Sorts what lies between two separators; the separators stay where they are. */
	var sortByName = function () {
		var list = items().slice();
		var sorted = [];
		var block = [];

		var flush = function () {
			block.sort( function ( a, b ) {
				if ( a.type !== b.type ) {
					return a.type === 'group' ? -1 : 1;
				}

				return label( a ).localeCompare( label( b ), undefined, { sensitivity: 'base' } );
			} );

			Array.prototype.push.apply( sorted, block );
			block = [];
		};

		list.forEach( function ( entry ) {
			if ( entry.type === 'separator' ) {
				flush();
				sorted.push( entry );
			} else {
				block.push( entry );
			}
		} );

		flush();

		items().length = 0;
		Array.prototype.push.apply( items(), sorted );

		touched();
		draw();
		statusElement.textContent = t.sorted;
	};

	/* ------------------------------------------------------------- dialogs */

	var ask = function ( dialog, title, fill, validate, accept ) {
		var opener = document.activeElement;
		var first = dialog.querySelector( 'input[data-field]' );
		var error = dialog.querySelector( '[data-error]' );

		dialog.querySelector( '[data-dialog-title]' ).textContent = title;

		if ( error ) {
			error.hidden = true;
		}

		fill();

		var finish = function ( ok ) {
			dialog.removeEventListener( 'keydown', onKey );
			dialog.querySelector( '[data-dialog-ok]' ).removeEventListener( 'click', onOk );
			dialog.querySelector( '[data-dialog-cancel]' ).removeEventListener( 'click', onCancel );
			dialog.removeEventListener( 'close', onClose );

			if ( dialog.open ) {
				dialog.close();
			}

			if ( ok ) {
				accept();
			}

			if ( opener && opener.focus && document.contains( opener ) ) {
				opener.focus();
			}
		};

		var onOk = function () {
			if ( ! validate() ) {
				return;
			}

			finish( true );
		};
		var onCancel = function () {
			finish( false );
		};
		var onClose = function () {
			// Closed on purpose while the media library is open above it.
			if ( dialog.hasAttribute( 'data-suspended' ) ) {
				return;
			}

			finish( false );
		};
		var onKey = function ( event ) {
			if ( event.key === 'Enter' && event.target.matches( 'input' ) ) {
				event.preventDefault();
				onOk();
			}
		};

		dialog.addEventListener( 'keydown', onKey );
		dialog.querySelector( '[data-dialog-ok]' ).addEventListener( 'click', onOk );
		dialog.querySelector( '[data-dialog-cancel]' ).addEventListener( 'click', onCancel );
		dialog.addEventListener( 'close', onClose );

		dialog.showModal();
		first.focus();
		first.select();
	};

	var editLink = function ( entry ) {
		var title = linkDialog.querySelector( '[data-field="title"]' );
		var url = linkDialog.querySelector( '[data-field="url"]' );
		var error = linkDialog.querySelector( '[data-error]' );
		var heading = entry ? t.edit : root.querySelector( '[data-act="add-link"]' ).textContent.trim();

		ask( linkDialog, heading, function () {
			title.value = entry ? entry.title : '';
			url.value = entry ? entry.url : '';
		}, function () {
			if ( url.value.trim() === '' ) {
				error.textContent = t.needUrl;
				error.hidden = false;
				url.focus();

				return false;
			}

			return true;
		}, function () {
			var address = url.value.trim();

			if ( ! entry ) {
				var created = { type: 'link', title: title.value.trim(), url: address, favicon: '', _k: newKey() };

				items().push( created );
			} else {
				if ( entry.url !== address ) {
					entry.favicon = '';
				}

				entry.title = title.value.trim();
				entry.url = address;
			}

			touched();
			draw();
		} );
	};

	var editGroup = function ( entry ) {
		var name = groupDialog.querySelector( '[data-field="name"]' );
		var preview = groupDialog.querySelector( '[data-icon-preview]' );
		var heading = entry ? t.edit : root.querySelector( '[data-act="add-group"]' ).textContent.trim();
		var icon = { id: entry ? entry.icon : 0, url: entry ? entry.iconUrl : '' };

		var drawPreview = function () {
			preview.textContent = '';
			preview.appendChild( icon.url ? Object.assign( tag( 'img', 'ownpremises-new-tab-fav__icon', { alt: '', width: '24', height: '24' } ), { src: icon.url } ) : tag( 'span', 'ownpremises-new-tab-folder', { 'aria-hidden': 'true' } ) );
		};

		var choose = function () {
			if ( ! window.wp || ! window.wp.media ) {
				return;
			}

			if ( ! iconFrame ) {
				iconFrame = window.wp.media( { title: t.iconChoose, button: { text: t.iconUse }, library: { type: 'image' }, multiple: false } );
			}

			iconFrame.off( 'select' );
			iconFrame.off( 'close' );
			iconFrame.on( 'select', function () {
				var attachment = iconFrame.state().get( 'selection' ).first().toJSON();
				var sizes = attachment.sizes || {};
				var thumb = sizes.thumbnail || sizes.medium || sizes.full || {};

				icon = { id: attachment.id, url: thumb.url || attachment.url };
				drawPreview();
			} );

			// A modal dialog covers everything that is not inside it, the media library included: it steps aside meanwhile.
			iconFrame.on( 'close', function () {
				groupDialog.removeAttribute( 'data-suspended' );

				if ( ! groupDialog.open ) {
					groupDialog.showModal();
				}
			} );

			groupDialog.setAttribute( 'data-suspended', '' );
			groupDialog.close();
			iconFrame.open();
		};

		var reset = function () {
			icon = { id: 0, url: '' };
			drawPreview();
		};

		var chooseButton = groupDialog.querySelector( '[data-icon-choose]' );
		var resetButton = groupDialog.querySelector( '[data-icon-reset]' );

		chooseButton.onclick = choose;
		resetButton.onclick = reset;

		ask( groupDialog, heading, function () {
			name.value = entry ? entry.name : '';
			drawPreview();
		}, function () {
			return true;
		}, function () {
			if ( ! entry ) {
				var created = { type: 'group', id: '', name: name.value.trim(), icon: icon.id, iconUrl: icon.url, links: [], _k: newKey() };

				bar.push( created );
				folder = created;
			} else {
				entry.name = name.value.trim();
				entry.icon = icon.id;
				entry.iconUrl = icon.url;
			}

			touched();
			draw();
		} );
	};

	/* -------------------------------------------------------------- events */

	root.addEventListener( 'click', function ( event ) {
		var control = event.target.closest( '[data-act], [data-folder]' );

		if ( ! control ) {
			if ( ! event.target.closest( '.ownpremises-new-tab-fav__more' ) ) {
				menuElement.hidden = true;
			}

			return;
		}

		if ( control.hasAttribute( 'data-folder' ) ) {
			var key = control.getAttribute( 'data-folder' );

			folder = key ? find( key ).entry : null;
			selected = {};
			draw();

			return;
		}

		var act = control.getAttribute( 'data-act' );
		var row = control.closest( '[data-key]' );
		var entry = row ? find( row.getAttribute( 'data-key' ) ).entry : null;

		if ( act === 'add-link' ) {
			editLink( null );
		} else if ( act === 'add-group' ) {
			editGroup( null );
		} else if ( act === 'add-separator' ) {
			items().push( { type: 'separator', _k: newKey() } );
			touched();
			draw();
		} else if ( act === 'more' ) {
			menuElement.hidden = ! menuElement.hidden;
			control.setAttribute( 'aria-expanded', menuElement.hidden ? 'false' : 'true' );
		} else if ( act === 'sort' ) {
			menuElement.hidden = true;
			sortByName();
		} else if ( act === 'edit' && entry ) {
			if ( entry.type === 'group' ) {
				editGroup( entry );
			} else {
				editLink( entry );
			}
		} else if ( act === 'open' && entry ) {
			folder = entry;
			selected = {};
			draw();
		} else if ( act === 'delete' && entry ) {
			remove( entry );
			touched();
			draw();
		} else if ( act === 'delete-selected' ) {
			Object.keys( selected ).forEach( function ( key ) {
				var found = find( key );

				if ( found ) {
					remove( found.entry );
				}
			} );
			selected = {};
			touched();
			draw();
		} else if ( act === 'clear-selection' ) {
			selected = {};
			draw();
		}
	} );

	listElement.addEventListener( 'change', function ( event ) {
		var check = event.target.closest( '.ownpremises-new-tab-fav__check' );

		if ( ! check ) {
			return;
		}

		var row = check.closest( '[data-key]' );
		var key = row.getAttribute( 'data-key' );

		if ( check.checked ) {
			selected[ key ] = true;
		} else {
			delete selected[ key ];
		}

		row.classList.toggle( 'is-selected', check.checked );
		drawSelection();
	} );

	moveSelect.addEventListener( 'change', function () {
		if ( moveSelect.value === '' ) {
			return;
		}

		var target = moveSelect.value === '*' ? null : find( moveSelect.value ).entry;

		moveTo( Object.keys( selected ), target );
		statusElement.textContent = t.moved;
	} );

	/* Arrow keys on the handle move a row; the focus stays with it. */
	listElement.addEventListener( 'keydown', function ( event ) {
		var handle = event.target.closest( '.ownpremises-new-tab-fav__handle' );

		if ( ! handle || ( event.key !== 'ArrowUp' && event.key !== 'ArrowDown' ) ) {
			return;
		}

		event.preventDefault();

		var key = handle.closest( '[data-key]' ).getAttribute( 'data-key' );
		var list = items();
		var index = list.indexOf( find( key ).entry );
		var to = index + ( event.key === 'ArrowDown' ? 1 : -1 );

		if ( to < 0 || to >= list.length ) {
			return;
		}

		list.splice( to, 0, list.splice( index, 1 )[ 0 ] );
		touched();
		draw();
		listElement.querySelector( '[data-key="' + key + '"] .ownpremises-new-tab-fav__handle' ).focus();
	} );

	/* Dragging: reorder in place, or drop on a group in the tree to move into it. */
	var nodeAt = function ( x, y ) {
		var hit = document.elementFromPoint( x, y );
		var node = hit ? hit.closest( '[data-folder]' ) : null;

		return node && treeElement.contains( node ) ? node : null;
	};

	if ( $ && $.fn && $.fn.sortable ) {
		$( listElement ).sortable( {
			items: '> li',
			handle: '.ownpremises-new-tab-fav__handle',
			// The handle is a button, which the widget would otherwise refuse to drag from.
			cancel: 'input, select, textarea, option',
			axis: false,
			tolerance: 'pointer',
			placeholder: 'ownpremises-new-tab-fav__placeholder',
			forcePlaceholderSize: true,
			start: function ( event, ui ) {
				ui.item.css( 'pointer-events', 'none' );
			},
			sort: function ( event ) {
				var node = nodeAt( event.clientX, event.clientY );

				Array.prototype.forEach.call( treeElement.querySelectorAll( '.is-drop' ), function ( marked ) {
					marked.classList.remove( 'is-drop' );
				} );

				if ( node ) {
					node.classList.add( 'is-drop' );
				}
			},
			stop: function ( event, ui ) {
				var node = nodeAt( event.clientX, event.clientY );
				var key = ui.item.attr( 'data-key' );

				ui.item.css( 'pointer-events', '' );

				if ( node ) {
					var target = node.getAttribute( 'data-folder' );
					var keys = selected[ key ] ? Object.keys( selected ) : [ key ];

					moveTo( keys, target ? find( target ).entry : null );
					statusElement.textContent = t.moved;

					return;
				}

				var order = Array.prototype.map.call( listElement.children, function ( row ) {
					return row.getAttribute( 'data-key' );
				} );
				var list = items();
				var before = list.slice();

				list.length = 0;
				order.forEach( function ( orderKey ) {
					before.forEach( function ( entry ) {
						if ( entry._k === orderKey ) {
							list.push( entry );
						}
					} );
				} );

				touched();
				draw();
			},
		} );
	}

	/* The menu closes with Escape. */
	root.addEventListener( 'keydown', function ( event ) {
		if ( event.key === 'Escape' && ! menuElement.hidden ) {
			menuElement.hidden = true;
			root.querySelector( '[data-act="more"]' ).setAttribute( 'aria-expanded', 'false' );
			root.querySelector( '[data-act="more"]' ).focus();
		}
	} );

	/* ----------------------------------------------------- saving, leaving */

	var field = function ( name, value ) {
		var input = tag( 'input', '', { type: 'hidden', name: name } );

		input.value = value;
		serialized.appendChild( input );
	};

	var serialize = function () {
		serialized.textContent = '';

		bar.forEach( function ( entry, i ) {
			var base = 'bar[' + i + ']';

			field( base + '[type]', entry.type );

			if ( entry.type === 'link' ) {
				field( base + '[title]', entry.title );
				field( base + '[url]', entry.url );
			} else if ( entry.type === 'group' ) {
				field( base + '[id]', entry.id );
				field( base + '[name]', entry.name );
				field( base + '[group_icon]', String( entry.icon || 0 ) );

				entry.links.forEach( function ( link, j ) {
					var linkBase = base + '[links][' + j + ']';

					field( linkBase + '[type]', link.type );

					if ( link.type === 'link' ) {
						field( linkBase + '[title]', link.title );
						field( linkBase + '[url]', link.url );
					}
				} );
			}
		} );
	};

	var form = root.closest( 'form' );

	if ( form ) {
		form.addEventListener( 'submit', function () {
			serialize();
			dirty = false;
		} );
	}

	window.addEventListener( 'beforeunload', function ( event ) {
		if ( dirty ) {
			event.preventDefault();
			event.returnValue = '';
		}
	} );

	draw();
}() );
