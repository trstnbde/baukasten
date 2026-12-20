/*
 * Baukasten Addon: Artifact Editor – the editor.
 *
 * Plain JavaScript, no framework and no build step beyond minifying. It
 * reads its configuration from the JSON block the template prints, because
 * nothing on the page is inline script. CodeMirror comes from WordPress
 * (wp-includes/js/codemirror); without it the editor falls back to the
 * textarea.
 *
 * No window.alert, confirm or prompt anywhere: every question is a <dialog>.
 */
( function () {
	'use strict';

	var root = document.getElementById( 'bkae' );
	var configNode = document.getElementById( 'bkae-config' );

	if ( ! root || ! configNode ) {
		return;
	}

	var config = JSON.parse( configNode.textContent );
	var t = config.strings;

	var SANDBOX_HTML = 'allow-scripts allow-forms allow-popups allow-popups-to-escape-sandbox allow-modals allow-downloads';
	var SANDBOX_MARKDOWN = 'allow-same-origin allow-popups allow-popups-to-escape-sandbox';
	var EXTENSIONS = { html: 'html', htm: 'html', md: 'markdown', markdown: 'markdown' };
	var SPLIT_MIN_WIDTH = 1100;

	var state = {
		folders: new Map(),
		artifacts: new Map(),
		current: null,
		selectedFolder: 0,
		expanded: new Set( readStorage( 'expanded', [] ) ),
		view: readStorage( 'view', 'code' ),
		trashOpen: false,
		draftCounter: 0,
		previewTimer: 0,
		previewToken: 0
	};

	/* ----------------------------------------------------------------- DOM */

	var el = {
		side: root.querySelector( '.bkae-side' ),
		tree: root.querySelector( '.bkae-tree' ),
		trashList: root.querySelector( '.bkae-trash' ),
		trashButton: root.querySelector( '[data-action="toggle-trash"]' ),
		main: root.querySelector( '.bkae-main' ),
		empty: root.querySelector( '.bkae-empty' ),
		work: root.querySelector( '.bkae-work' ),
		name: root.querySelector( '.bkae-file__name' ),
		badge: root.querySelector( '.bkae-file__type' ),
		status: root.querySelector( '.bkae-file__status' ),
		address: root.querySelector( '.bkae-file__address' ),
		panes: root.querySelector( '.bkae-panes' ),
		textarea: root.querySelector( '.bkae-code textarea' ),
		frame: root.querySelector( '.bkae-preview iframe' ),
		previewNote: root.querySelector( '.bkae-preview__note' ),
		fileInput: root.querySelector( '.bkae-file-input' ),
		dialog: document.getElementById( 'bkae-dialog' ),
		menu: document.getElementById( 'bkae-menu' ),
		toast: root.querySelector( '.bkae-toast' ),
		overlay: root.querySelector( '.bkae-overlay' )
	};

	/* ------------------------------------------------------------- Helpers */

	function readStorage( key, fallback ) {
		try {
			var value = window.localStorage.getItem( 'bkae:' + config.pageId + ':' + key );
			return null === value ? fallback : JSON.parse( value );
		} catch ( e ) {
			return fallback;
		}
	}

	function writeStorage( key, value ) {
		try {
			window.localStorage.setItem( 'bkae:' + config.pageId + ':' + key, JSON.stringify( value ) );
		} catch ( e ) {
			// Private windows and blocked storage: the editor works without it.
		}
	}

	function format( text ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		var index = 0;

		return String( text ).replace( /%(\d+\$)?[sd]/g, function ( match, position ) {
			var value = position ? args[ parseInt( position, 10 ) - 1 ] : args[ index++ ];
			return undefined === value ? '' : String( value );
		} );
	}

	function typeOf( name ) {
		var dot = name.lastIndexOf( '.' );
		return dot > 0 ? ( EXTENSIONS[ name.slice( dot + 1 ).toLowerCase() ] || '' ) : '';
	}

	function baseOf( name ) {
		var dot = name.lastIndexOf( '.' );
		return dot > 0 ? name.slice( 0, dot ) : name;
	}

	function byteLength( text ) {
		return new Blob( [ text ] ).size;
	}

	function formatSize( bytes ) {
		if ( bytes < 1024 ) {
			return format( t.bytes, bytes );
		}

		if ( bytes < 1024 * 1024 ) {
			return format( t.kilobytes, ( bytes / 1024 ).toFixed( bytes < 10240 ? 1 : 0 ).replace( '.', t.decimal ) );
		}

		return format( t.megabytes, ( bytes / 1048576 ).toFixed( 1 ).replace( '.', t.decimal ) );
	}

	function make( tag, attributes, children ) {
		var node = document.createElement( tag );

		Object.keys( attributes || {} ).forEach( function ( key ) {
			var value = attributes[ key ];

			if ( null === value || undefined === value || false === value ) {
				return;
			}

			if ( 'text' === key ) {
				node.textContent = value;
			} else if ( 'class' === key ) {
				node.className = value;
			} else if ( 0 === key.indexOf( 'on' ) && 'function' === typeof value ) {
				node.addEventListener( key.slice( 2 ), value );
			} else {
				node.setAttribute( key, true === value ? '' : value );
			}
		} );

		( children || [] ).forEach( function ( child ) {
			if ( child ) {
				node.appendChild( 'string' === typeof child ? document.createTextNode( child ) : child );
			}
		} );

		return node;
	}

	function icon( name ) {
		var span = make( 'span', { class: 'bkae-icon bkae-icon--' + name, 'aria-hidden': 'true' } );
		span.innerHTML = config.icons[ name ] || '';
		return span;
	}

	function siblingsOf( parent, exceptId ) {
		var names = [];

		state.folders.forEach( function ( folder ) {
			if ( ! folder.trashed && folder.parent === parent && folder.id !== exceptId ) {
				names.push( folder.name.toLowerCase() );
			}
		} );

		state.artifacts.forEach( function ( artifact ) {
			if ( ! artifact.trashed && artifact.parent === parent && artifact.id !== exceptId ) {
				names.push( artifact.name.toLowerCase() );
			}
		} );

		return names;
	}

	function freeName( name, parent ) {
		var taken = siblingsOf( parent, null );
		var type = typeOf( name );
		var base = type ? baseOf( name ) : name;
		var extension = type ? name.slice( base.length ) : '';
		var candidate = name;
		var number = 2;

		while ( -1 !== taken.indexOf( candidate.toLowerCase() ) ) {
			candidate = base + ' (' + number + ')' + extension;
			number++;
		}

		return candidate;
	}

	function folderPath( id ) {
		var parts = [];
		var folder = state.folders.get( id );

		while ( folder ) {
			parts.unshift( folder.name );
			folder = state.folders.get( folder.parent );
		}

		return parts.join( ' / ' );
	}

	function isInside( folderId, ancestorId ) {
		var folder = state.folders.get( folderId );

		while ( folder ) {
			if ( folder.id === ancestorId ) {
				return true;
			}

			folder = state.folders.get( folder.parent );
		}

		return false;
	}

	/* ----------------------------------------------------------------- API */

	function api( method, path, body ) {
		var headers = {
			'X-WP-Nonce': config.restNonce,
			'X-Baukasten-Editor-Page': String( config.pageId ),
			'X-Baukasten-Editor-Nonce': config.nonce
		};

		if ( undefined !== body ) {
			headers[ 'Content-Type' ] = 'application/json';
		}

		return window.fetch( config.rest + path, {
			method: method,
			headers: headers,
			credentials: 'same-origin',
			cache: 'no-store',
			body: undefined === body ? undefined : JSON.stringify( body )
		} ).then( function ( response ) {
			return response.json().catch( function () {
				return {};
			} ).then( function ( data ) {
				if ( ! response.ok ) {
					var error = new Error( ( data && data.message ) || t.error );
					error.code = data && data.code;
					error.status = response.status;
					throw error;
				}

				return data;
			} );
		}, function () {
			var error = new Error( t.networkError );
			error.code = 'network';
			throw error;
		} );
	}

	function loadTree( data ) {
		state.folders = new Map();
		state.artifacts = new Map();

		data.folders.forEach( function ( folder ) {
			state.folders.set( folder.id, folder );
		} );

		data.artifacts.forEach( function ( artifact ) {
			state.artifacts.set( artifact.id, artifact );
		} );

		if ( state.selectedFolder && ! liveFolder( state.selectedFolder ) ) {
			state.selectedFolder = 0;
		}

		renderTree();
		renderTrash();
	}

	function refresh() {
		return api( 'GET', 'tree' ).then( loadTree );
	}

	function liveFolder( id ) {
		var folder = state.folders.get( id );
		return folder && ! folder.trashed ? folder : null;
	}

	/* ------------------------------------------------------------ The tree */

	function childrenOf( parent ) {
		var folders = [];
		var files = [];

		state.folders.forEach( function ( folder ) {
			if ( ! folder.trashed && folder.parent === parent ) {
				folders.push( folder );
			}
		} );

		state.artifacts.forEach( function ( artifact ) {
			if ( ! artifact.trashed && artifact.parent === parent ) {
				files.push( artifact );
			}
		} );

		if ( state.current && state.current.isNew && state.current.parent === parent ) {
			files.push( state.current );
		}

		var collator = new Intl.Collator( config.lang, { numeric: true, sensitivity: 'base' } );
		var order = function ( a, b ) {
			return collator.compare( a.name, b.name );
		};

		return folders.sort( order ).concat( files.sort( order ) );
	}

	function renderTree() {
		var list = make( 'ul', { class: 'bkae-tree__list', role: 'tree', 'aria-label': t.files } );

		renderLevel( list, 0, 1 );

		el.tree.replaceChildren( list );

		if ( ! list.children.length ) {
			el.tree.appendChild( make( 'p', { class: 'bkae-tree__empty', text: t.emptyTree } ) );
		}

		makeRovingFocus();
	}

	function renderLevel( list, parent, level ) {
		childrenOf( parent ).forEach( function ( item ) {
			list.appendChild( 'type' in item ? fileItem( item, level ) : folderItem( item, level ) );
		} );
	}

	function folderItem( folder, level ) {
		var open = state.expanded.has( folder.id );
		var selected = state.selectedFolder === folder.id && ! state.current;
		var item = make( 'li', {
			class: 'bkae-node bkae-node--folder',
			role: 'treeitem',
			'aria-expanded': open ? 'true' : 'false',
			'aria-selected': selected ? 'true' : 'false',
			'aria-level': String( level ),
			'data-folder': String( folder.id )
		} );

		var row = make( 'div', { class: 'bkae-row', draggable: 'true', style: '--level:' + level }, [
			make( 'button', {
				type: 'button',
				class: 'bkae-row__main',
				tabindex: '-1',
				onclick: function () {
					toggleFolder( folder.id );
				}
			}, [ icon( open ? 'folder-open' : 'folder' ), make( 'span', { class: 'bkae-row__name', text: folder.name } ) ] ),
			make( 'button', {
				type: 'button',
				class: 'bkae-row__more',
				tabindex: '-1',
				'aria-label': format( t.actionsFor, folder.name ),
				'aria-haspopup': 'menu',
				onclick: function ( event ) {
					event.stopPropagation();
					openMenu( event.currentTarget, folderActions( folder ) );
				}
			}, [ icon( 'more' ) ] )
		] );

		dragSource( row, { kind: 'folder', id: folder.id } );
		dropTarget( row, folder.id );

		item.appendChild( row );

		if ( open ) {
			var group = make( 'ul', { role: 'group' } );
			renderLevel( group, folder.id, level + 1 );
			item.appendChild( group );
		}

		return item;
	}

	function fileItem( artifact, level ) {
		var current = state.current && ( state.current === artifact || state.current.id === artifact.id );
		var item = make( 'li', {
			class: 'bkae-node bkae-node--file' + ( artifact.isNew ? ' is-new' : '' ),
			role: 'treeitem',
			'aria-selected': current ? 'true' : 'false',
			'aria-level': String( level ),
			'data-artifact': artifact.isNew ? 'new' : String( artifact.id )
		} );

		var row = make( 'div', { class: 'bkae-row', draggable: artifact.isNew ? 'false' : 'true', style: '--level:' + level }, [
			make( 'button', {
				type: 'button',
				class: 'bkae-row__main',
				tabindex: '-1',
				onclick: function () {
					if ( ! artifact.isNew ) {
						openArtifact( artifact.id );
					}
				}
			}, [
				icon( 'markdown' === artifact.type ? 'file-md' : 'file-html' ),
				make( 'span', { class: 'bkae-row__name', text: artifact.name } ),
				artifact.isNew ? make( 'span', { class: 'bkae-row__badge', text: t.newBadge } ) : null,
				current && state.current.dirty ? make( 'span', { class: 'bkae-row__dirty', title: t.unsaved, 'aria-label': t.unsaved } ) : null
			] ),
			artifact.isNew ? null : make( 'button', {
				type: 'button',
				class: 'bkae-row__more',
				tabindex: '-1',
				'aria-label': format( t.actionsFor, artifact.name ),
				'aria-haspopup': 'menu',
				onclick: function ( event ) {
					event.stopPropagation();
					openMenu( event.currentTarget, fileActions( artifact ) );
				}
			}, [ icon( 'more' ) ] )
		] );

		if ( ! artifact.isNew ) {
			dragSource( row, { kind: 'artifact', id: artifact.id } );
		}

		dropTarget( row, artifact.parent );
		item.appendChild( row );

		return item;
	}

	function toggleFolder( id ) {
		var wasSelected = state.selectedFolder === id;

		state.selectedFolder = id;

		if ( state.expanded.has( id ) && wasSelected ) {
			state.expanded.delete( id );
		} else {
			state.expanded.add( id );
		}

		writeStorage( 'expanded', Array.from( state.expanded ) );
		renderTree();
		focusRow( '[data-folder="' + id + '"]' );
	}

	function expandTo( folderId ) {
		var folder = state.folders.get( folderId );

		while ( folder ) {
			state.expanded.add( folder.id );
			folder = state.folders.get( folder.parent );
		}

		writeStorage( 'expanded', Array.from( state.expanded ) );
	}

	/* Keyboard: one tab stop for the tree, arrows inside, as the ARIA tree pattern has it. */

	function rows() {
		return Array.prototype.slice.call( el.tree.querySelectorAll( '.bkae-row__main' ) );
	}

	function makeRovingFocus() {
		var all = rows();

		if ( ! all.length ) {
			return;
		}

		var selected = el.tree.querySelector( '[aria-selected="true"] > .bkae-row > .bkae-row__main' );
		( selected || all[ 0 ] ).setAttribute( 'tabindex', '0' );
	}

	function focusRow( selector ) {
		var row = el.tree.querySelector( selector + ' > .bkae-row > .bkae-row__main' );

		if ( row ) {
			rows().forEach( function ( other ) {
				other.setAttribute( 'tabindex', '-1' );
			} );
			row.setAttribute( 'tabindex', '0' );
			row.focus();
		}
	}

	el.tree.addEventListener( 'keydown', function ( event ) {
		var target = event.target;

		if ( ! target.classList.contains( 'bkae-row__main' ) ) {
			return;
		}

		var all = rows();
		var index = all.indexOf( target );
		var item = target.closest( '[role="treeitem"]' );
		var next = null;

		switch ( event.key ) {
			case 'ArrowDown':
				next = all[ index + 1 ];
				break;
			case 'ArrowUp':
				next = all[ index - 1 ];
				break;
			case 'Home':
				next = all[ 0 ];
				break;
			case 'End':
				next = all[ all.length - 1 ];
				break;
			case 'ArrowRight':
				if ( item.dataset.folder && 'false' === item.getAttribute( 'aria-expanded' ) ) {
					toggleFolder( parseInt( item.dataset.folder, 10 ) );
				} else {
					next = all[ index + 1 ];
				}
				break;
			case 'ArrowLeft':
				if ( item.dataset.folder && 'true' === item.getAttribute( 'aria-expanded' ) ) {
					state.expanded.delete( parseInt( item.dataset.folder, 10 ) );
					writeStorage( 'expanded', Array.from( state.expanded ) );
					renderTree();
					focusRow( '[data-folder="' + item.dataset.folder + '"]' );
				} else {
					var parentItem = item.parentElement.closest( '[role="treeitem"]' );
					next = parentItem ? parentItem.querySelector( '.bkae-row__main' ) : null;
				}
				break;
			case 'F2':
				var more = target.parentElement.querySelector( '.bkae-row__more' );
				if ( more ) {
					more.click();
				}
				break;
			default:
				return;
		}

		event.preventDefault();

		if ( next ) {
			target.setAttribute( 'tabindex', '-1' );
			next.setAttribute( 'tabindex', '0' );
			next.focus();
		}
	} );

	/* Drag and drop: rows onto folders, and files from the desktop. */

	var dragged = null;

	function dragSource( row, payload ) {
		row.addEventListener( 'dragstart', function ( event ) {
			dragged = payload;
			event.dataTransfer.effectAllowed = 'move';
			event.dataTransfer.setData( 'text/plain', payload.kind + ':' + payload.id );
			row.classList.add( 'is-dragging' );
		} );

		row.addEventListener( 'dragend', function () {
			dragged = null;
			row.classList.remove( 'is-dragging' );
			clearDropMarks();
		} );
	}

	function dropTarget( node, folderId ) {
		var isRoot = node === el.tree;

		node.addEventListener( 'dragover', function ( event ) {
			if ( ! canDrop( event, folderId ) ) {
				// A row that does not take the drop must not hand it on to the
				// tree, which would read it as "move to the top level".
				if ( ! isRoot ) {
					event.stopPropagation();
				}
				return;
			}

			event.preventDefault();
			event.stopPropagation();
			event.dataTransfer.dropEffect = dragged ? 'move' : 'copy';
			clearDropMarks();
			markDrop( folderId );
		} );

		node.addEventListener( 'dragleave', function ( event ) {
			if ( ! node.contains( event.relatedTarget ) ) {
				clearDropMarks();
			}
		} );

		node.addEventListener( 'drop', function ( event ) {
			if ( ! canDrop( event, folderId ) ) {
				if ( ! isRoot ) {
					event.stopPropagation();
				}
				return;
			}

			event.preventDefault();
			event.stopPropagation();
			clearDropMarks();

			if ( dragged ) {
				var payload = dragged;
				dragged = null;
				move( payload.kind, payload.id, folderId );
			} else if ( event.dataTransfer.files && event.dataTransfer.files.length ) {
				importFiles( event.dataTransfer.files, folderId );
			}
		} );
	}

	function canDrop( event, folderId ) {
		if ( dragged ) {
			if ( 'folder' === dragged.kind && ( dragged.id === folderId || isInside( folderId, dragged.id ) ) ) {
				return false;
			}

			var item = 'folder' === dragged.kind ? state.folders.get( dragged.id ) : state.artifacts.get( dragged.id );
			return !! item && item.parent !== folderId;
		}

		return !! event.dataTransfer && -1 !== Array.prototype.indexOf.call( event.dataTransfer.types, 'Files' );
	}

	function markDrop( folderId ) {
		var node = folderId ? el.tree.querySelector( '[data-folder="' + folderId + '"] > .bkae-row' ) : el.tree;

		if ( node ) {
			node.classList.add( 'is-drop-target' );
		}
	}

	function clearDropMarks() {
		root.querySelectorAll( '.is-drop-target' ).forEach( function ( node ) {
			node.classList.remove( 'is-drop-target' );
		} );
	}

	dropTarget( el.tree, 0 );

	/* ------------------------------------------------------------- Actions */

	function folderActions( folder ) {
		return [
			{ label: t.newFileHere, icon: 'file-plus', run: function () {
				newFile( folder.id );
			} },
			{ label: t.newFolderHere, icon: 'folder-plus', run: function () {
				newFolder( folder.id );
			} },
			{ label: t.importHere, icon: 'upload', run: function () {
				pickFiles( folder.id );
			} },
			{ separator: true },
			{ label: t.rename, icon: 'pencil', run: function () {
				renameFolder( folder );
			} },
			{ label: t.move, icon: 'move', run: function () {
				chooseMove( 'folder', folder );
			} },
			{ separator: true },
			{ label: t.trashAction, icon: 'trash', danger: true, run: function () {
				trashItem( 'folder', folder );
			} }
		];
	}

	function fileActions( artifact ) {
		return [
			{ label: t.open, icon: 'external', run: function () {
				window.open( artifact.url, '_blank', 'noopener' );
			} },
			{ label: t.copyLink, icon: 'link', run: function () {
				copyLink( artifact.url );
			} },
			{ separator: true },
			{ label: t.rename, icon: 'pencil', run: function () {
				renameFile( artifact );
			} },
			{ label: t.move, icon: 'move', run: function () {
				chooseMove( 'artifact', artifact );
			} },
			{ separator: true },
			{ label: t.trashAction, icon: 'trash', danger: true, run: function () {
				trashItem( 'artifact', artifact );
			} }
		];
	}

	function targetFolder() {
		if ( state.current ) {
			return state.current.parent;
		}

		return liveFolder( state.selectedFolder ) ? state.selectedFolder : 0;
	}

	function newFile( parent ) {
		parent = undefined === parent ? targetFolder() : parent;

		guard().then( function ( go ) {
			if ( ! go ) {
				return;
			}

			return askName( {
				title: t.newFile,
				label: t.fileName,
				value: '',
				withType: true,
				parent: parent,
				confirm: t.create
			} ).then( function ( name ) {
				if ( null === name ) {
					return;
				}

				state.draftCounter++;
				expandTo( parent );
				setCurrent( {
					id: null,
					isNew: true,
					draft: state.draftCounter,
					name: name,
					parent: parent,
					type: typeOf( name ),
					content: '',
					saved: '',
					modified: '',
					url: '',
					dirty: true
				} );
				closeSide();
				editor.focus();
			} );
		} );
	}

	function newFolder( parent ) {
		parent = undefined === parent ? targetFolder() : parent;

		askName( {
			title: t.newFolder,
			label: t.folderName,
			value: '',
			parent: parent,
			confirm: t.create
		} ).then( function ( name ) {
			if ( null === name ) {
				return;
			}

			return api( 'POST', 'folders', { name: name, parent: parent } ).then( function ( folder ) {
				state.folders.set( folder.id, folder );
				expandTo( folder.id );
				state.selectedFolder = folder.id;
				renderTree();
				focusRow( '[data-folder="' + folder.id + '"]' );
			} );
		} ).catch( fail );
	}

	function renameFolder( folder ) {
		askName( {
			title: t.renameTitle,
			label: t.folderName,
			value: folder.name,
			parent: folder.parent,
			except: folder.id,
			confirm: t.rename
		} ).then( function ( name ) {
			if ( null === name || name === folder.name ) {
				return;
			}

			return api( 'PUT', 'folders/' + folder.id, { name: name } ).then( function ( updated ) {
				state.folders.set( updated.id, updated );
				renderTree();
				toast( t.renamed );
			} );
		} ).catch( fail );
	}

	function renameFile( artifact ) {
		var isCurrent = state.current && ( state.current === artifact || state.current.id === artifact.id );

		askName( {
			title: t.renameTitle,
			label: t.fileName,
			value: artifact.name,
			withType: true,
			parent: artifact.parent,
			except: artifact.id,
			confirm: t.rename
		} ).then( function ( name ) {
			if ( null === name || name === artifact.name ) {
				return;
			}

			if ( artifact.isNew ) {
				artifact.name = name;
				artifact.type = typeOf( name );
				showCurrent();
				renderTree();
				return;
			}

			return api( 'PUT', 'artifacts/' + artifact.id, { name: name } ).then( function ( updated ) {
				state.artifacts.set( updated.id, strip( updated ) );

				if ( isCurrent ) {
					state.current.name = updated.name;
					state.current.type = updated.type;
					state.current.modified = updated.modified;
					showCurrent();
				}

				renderTree();
				toast( t.renamed );
			} );
		} ).catch( fail );
	}

	function chooseMove( kind, item ) {
		askFolder( {
			title: format( t.moveTitle, item.name ),
			exclude: 'folder' === kind ? item.id : null,
			current: item.parent
		} ).then( function ( folderId ) {
			if ( null !== folderId ) {
				move( kind, item.id, folderId );
			}
		} );
	}

	function move( kind, id, folderId ) {
		var item = 'folder' === kind ? state.folders.get( id ) : state.artifacts.get( id );

		if ( ! item || item.parent === folderId ) {
			return;
		}

		if ( -1 !== siblingsOf( folderId, id ).indexOf( item.name.toLowerCase() ) ) {
			fail( new Error( format( t.nameTaken, item.name ) ) );
			return;
		}

		var path = ( 'folder' === kind ? 'folders/' : 'artifacts/' ) + id;

		api( 'PUT', path, { parent: folderId } ).then( function ( updated ) {
			if ( 'folder' === kind ) {
				state.folders.set( updated.id, updated );
			} else {
				state.artifacts.set( updated.id, strip( updated ) );

				if ( state.current && state.current.id === updated.id ) {
					state.current.parent = updated.parent;
					state.current.modified = updated.modified;
				}
			}

			expandTo( folderId );
			renderTree();
			toast( format( t.moved, item.name, folderId ? folderPath( folderId ) : t.topLevel ) );
		} ).catch( fail );
	}

	function trashItem( kind, item ) {
		ask( {
			title: t.trashTitle,
			text: format( 'folder' === kind ? t.trashFolder : t.trashFile, item.name ),
			buttons: [
				{ label: t.cancel, value: false },
				{ label: t.trashAction, value: true, danger: true, primary: true }
			]
		} ).then( function ( yes ) {
			if ( ! yes ) {
				return;
			}

			return api( 'DELETE', ( 'folder' === kind ? 'folders/' : 'artifacts/' ) + item.id ).then( function ( tree ) {
				var current = state.current;
				var closes = current && ! current.isNew && (
					( 'artifact' === kind && current.id === item.id ) ||
					( 'folder' === kind && ( current.parent === item.id || isInside( current.parent, item.id ) ) )
				);

				loadTree( tree );

				if ( closes ) {
					setCurrent( null );
				}

				toast( t.trashed );
			} );
		} ).catch( fail );
	}

	function restoreItem( id ) {
		api( 'POST', 'restore/' + id ).then( function ( tree ) {
			loadTree( tree );
			toast( t.restored );
		} ).catch( fail );
	}

	function strip( artifact ) {
		var copy = Object.assign( {}, artifact );
		delete copy.content;
		return copy;
	}

	/* ------------------------------------------------------------ The file */

	function openArtifact( id, skipGuard ) {
		if ( state.current && state.current.id === id ) {
			closeSide();
			return Promise.resolve();
		}

		return ( skipGuard ? Promise.resolve( true ) : guard() ).then( function ( go ) {
			if ( ! go ) {
				return;
			}

			setBusy( true );

			return api( 'GET', 'artifacts/' + id ).then( function ( artifact ) {
				state.artifacts.set( artifact.id, strip( artifact ) );
				expandTo( artifact.parent );
				setCurrent( {
					id: artifact.id,
					isNew: false,
					name: artifact.name,
					parent: artifact.parent,
					type: artifact.type,
					content: artifact.content,
					saved: artifact.content,
					modified: artifact.modified,
					url: artifact.url,
					dirty: false
				} );
				closeSide();
			} );
		} ).catch( fail ).then( function () {
			setBusy( false );
		} );
	}

	function setCurrent( file ) {
		state.current = file;

		if ( file && file.id ) {
			history.replaceState( null, '', '#artifact-' + file.id );
		} else if ( window.location.hash ) {
			history.replaceState( null, '', window.location.pathname + window.location.search );
		}

		if ( file ) {
			state.selectedFolder = file.parent;
			editor.load( file.content, file.type );
		}

		showCurrent();
		renderTree();
		updatePreview( true );
	}

	function showCurrent() {
		var file = state.current;

		el.empty.hidden = !! file;
		el.work.hidden = ! file;
		root.classList.toggle( 'has-file', !! file );

		if ( ! file ) {
			document.title = config.title;
			return;
		}

		el.name.textContent = file.name;
		el.badge.textContent = 'markdown' === file.type ? 'MD' : 'HTML';
		el.badge.className = 'bkae-file__type bkae-file__type--' + file.type;
		document.title = file.name + ' – ' + config.title;

		if ( file.url ) {
			el.address.replaceChildren( make( 'a', { href: file.url, target: '_blank', rel: 'noopener', text: file.url.replace( /^https?:\/\//, '' ) } ) );
		} else {
			el.address.textContent = t.addressOnSave;
		}

		root.querySelectorAll( '[data-needs-url]' ).forEach( function ( button ) {
			button.disabled = ! file.url;
		} );

		updateStatus();
	}

	function updateStatus() {
		var file = state.current;

		if ( ! file ) {
			return;
		}

		var size = byteLength( file.content );
		var over = size > config.maxSize;

		el.status.textContent = ( file.dirty ? t.unsaved : t.saved ) + ' · ' + formatSize( size );
		el.status.classList.toggle( 'is-dirty', file.dirty );
		el.status.classList.toggle( 'is-over', over );

		if ( over ) {
			el.status.textContent += ' · ' + format( t.tooLarge, formatSize( config.maxSize ) );
		}

		root.querySelector( '[data-action="save"]' ).classList.toggle( 'is-dirty', file.dirty );
	}

	function onEdit( content ) {
		var file = state.current;

		if ( ! file ) {
			return;
		}

		var wasDirty = file.dirty;

		file.content = content;
		file.dirty = file.isNew || content !== file.saved;

		updateStatus();

		if ( wasDirty !== file.dirty ) {
			renderTree();
		}

		if ( 'split' === effectiveView() ) {
			window.clearTimeout( state.previewTimer );
			state.previewTimer = window.setTimeout( function () {
				updatePreview( false );
			}, 'markdown' === file.type ? 500 : 700 );
		}
	}

	function save( overwrite ) {
		var file = state.current;

		if ( ! file || el.work.classList.contains( 'is-saving' ) ) {
			return Promise.resolve( false );
		}

		if ( byteLength( file.content ) > config.maxSize ) {
			fail( new Error( format( t.tooLarge, formatSize( config.maxSize ) ) ) );
			return Promise.resolve( false );
		}

		var content = file.content;
		var request = file.isNew ?
			api( 'POST', 'artifacts', { name: file.name, parent: file.parent, content: content } ) :
			api( 'PUT', 'artifacts/' + file.id, { content: content, modified: overwrite ? '' : file.modified } );

		el.work.classList.add( 'is-saving' );
		el.status.textContent = t.saving;

		return request.then( function ( artifact ) {
			var wasNew = file.isNew;

			state.artifacts.set( artifact.id, strip( artifact ) );

			file.id = artifact.id;
			file.isNew = false;
			file.name = artifact.name;
			file.url = artifact.url;
			file.modified = artifact.modified;
			file.saved = content;
			file.dirty = file.content !== content;

			if ( wasNew ) {
				history.replaceState( null, '', '#artifact-' + file.id );
			}

			showCurrent();
			renderTree();
			toast( wasNew ? t.savedFirst : t.savedToast );

			return true;
		} ).catch( function ( error ) {
			if ( 'baukasten_ae_conflict' === error.code ) {
				return ask( {
					title: t.conflictTitle,
					text: format( t.conflictText, file.name ),
					buttons: [
						{ label: t.cancel, value: false },
						{ label: t.overwrite, value: true, danger: true, primary: true }
					]
				} ).then( function ( yes ) {
					el.work.classList.remove( 'is-saving' );
					return yes ? save( true ) : ( updateStatus(), false );
				} );
			}

			updateStatus();
			fail( error );
			return false;
		} ).then( function ( result ) {
			el.work.classList.remove( 'is-saving' );
			return result;
		} );
	}

	/**
	 * Asks what to do with unsaved changes. Resolves true when it is fine to go on.
	 */
	function guard() {
		var file = state.current;

		if ( ! file || ! file.dirty ) {
			return Promise.resolve( true );
		}

		return ask( {
			title: t.unsavedTitle,
			text: format( file.isNew ? t.unsavedNew : t.unsavedText, file.name ),
			buttons: [
				{ label: t.cancel, value: 'cancel' },
				{ label: t.discard, value: 'discard', danger: true },
				{ label: t.save, value: 'save', primary: true }
			]
		} ).then( function ( answer ) {
			if ( 'save' === answer ) {
				return save( false );
			}

			if ( 'discard' === answer ) {
				file.dirty = false;
				return true;
			}

			return false;
		} );
	}

	function download() {
		var file = state.current;

		if ( ! file ) {
			return;
		}

		var blob = new Blob( [ file.content ], { type: ( 'markdown' === file.type ? 'text/markdown' : 'text/html' ) + ';charset=utf-8' } );
		var url = URL.createObjectURL( blob );
		var link = make( 'a', { href: url, download: file.name } );

		document.body.appendChild( link );
		link.click();
		link.remove();
		window.setTimeout( function () {
			URL.revokeObjectURL( url );
		}, 1000 );
	}

	function copyLink( url ) {
		if ( ! url ) {
			return;
		}

		var done = function () {
			toast( t.linkCopied );
		};

		if ( navigator.clipboard && window.isSecureContext ) {
			navigator.clipboard.writeText( url ).then( done, function () {
				copyFallback( url ) && done();
			} );
		} else if ( copyFallback( url ) ) {
			done();
		}
	}

	function copyFallback( text ) {
		var field = make( 'textarea', { class: 'bkae-offscreen', readonly: true } );

		field.value = text;
		document.body.appendChild( field );
		field.select();

		var ok = false;

		try {
			ok = document.execCommand( 'copy' );
		} catch ( e ) {
			ok = false;
		}

		field.remove();
		return ok;
	}

	/* -------------------------------------------------------------- Import */

	function pickFiles( folderId ) {
		el.fileInput.dataset.folder = String( undefined === folderId ? targetFolder() : folderId );
		el.fileInput.value = '';
		el.fileInput.click();
	}

	el.fileInput.addEventListener( 'change', function () {
		if ( el.fileInput.files.length ) {
			importFiles( el.fileInput.files, parseInt( el.fileInput.dataset.folder || '0', 10 ) );
		}
	} );

	function importFiles( fileList, folderId ) {
		var files = Array.prototype.slice.call( fileList );
		var rejected = files.filter( function ( file ) {
			return ! typeOf( file.name );
		} );
		var accepted = files.filter( function ( file ) {
			return typeOf( file.name );
		} );
		var tooLarge = accepted.filter( function ( file ) {
			return file.size > config.maxSize;
		} );

		accepted = accepted.filter( function ( file ) {
			return file.size <= config.maxSize;
		} );

		if ( rejected.length ) {
			fail( new Error( format( t.importOnly, rejected.map( function ( file ) {
				return file.name;
			} ).join( ', ' ) ) ) );
		}

		if ( tooLarge.length ) {
			fail( new Error( format( t.importTooLarge, formatSize( config.maxSize ), tooLarge.map( function ( file ) {
				return file.name;
			} ).join( ', ' ) ) ) );
		}

		if ( ! accepted.length ) {
			return;
		}

		setBusy( true );

		var last = null;
		var count = 0;

		accepted.reduce( function ( chain, file ) {
			return chain.then( function () {
				return file.text();
			} ).then( function ( content ) {
				var name = freeName( file.name, folderId );

				return api( 'POST', 'artifacts', { name: name, parent: folderId, content: content } ).then( function ( artifact ) {
					state.artifacts.set( artifact.id, strip( artifact ) );
					last = artifact;
					count++;
				} );
			} );
		}, Promise.resolve() ).catch( fail ).then( function () {
			setBusy( false );
			expandTo( folderId );
			renderTree();

			if ( count ) {
				toast( format( 1 === count ? t.importedOne : t.importedMany, count ) );
			}

			if ( last && ( ! state.current || ! state.current.dirty ) ) {
				openArtifact( last.id, true );
			}
		} );
	}

	/* ------------------------------------------------------------- Preview */

	function effectiveView() {
		if ( 'split' === state.view && window.innerWidth < SPLIT_MIN_WIDTH ) {
			return 'code';
		}

		return state.view;
	}

	function setView( view ) {
		state.view = view;
		writeStorage( 'view', view );
		applyView();
	}

	function applyView() {
		var view = effectiveView();

		el.panes.dataset.view = view;

		root.querySelectorAll( '[data-view]' ).forEach( function ( button ) {
			button.setAttribute( 'aria-pressed', button.dataset.view === state.view ? 'true' : 'false' );
		} );

		if ( 'code' !== view ) {
			updatePreview( true );
		}

		editor.refresh();
	}

	function updatePreview( immediate ) {
		var file = state.current;

		if ( ! file || 'code' === effectiveView() ) {
			return;
		}

		window.clearTimeout( state.previewTimer );

		var token = ++state.previewToken;

		if ( 'html' === file.type ) {
			el.frame.setAttribute( 'sandbox', SANDBOX_HTML );
			el.frame.srcdoc = file.content;
			el.previewNote.hidden = true;
			return;
		}

		if ( immediate ) {
			el.previewNote.hidden = false;
			el.previewNote.textContent = t.previewLoading;
		}

		api( 'POST', 'preview', { content: file.content, name: file.name } ).then( function ( data ) {
			if ( token !== state.previewToken ) {
				return;
			}

			el.frame.setAttribute( 'sandbox', SANDBOX_MARKDOWN );
			el.frame.srcdoc = markdownDocument( highlight( data.html ), data.title );
			el.previewNote.hidden = true;
		} ).catch( function ( error ) {
			if ( token === state.previewToken ) {
				el.previewNote.hidden = false;
				el.previewNote.textContent = error.message;
			}
		} );
	}

	function highlight( html ) {
		if ( ! window.hljs ) {
			return html;
		}

		var template = document.createElement( 'template' );
		template.innerHTML = html;

		template.content.querySelectorAll( 'pre code' ).forEach( function ( block ) {
			window.hljs.highlightElement( block );
		} );

		return template.innerHTML;
	}

	function markdownDocument( body, title ) {
		var a = config.markdown;
		var escape = function ( value ) {
			return String( value ).replace( /[&<>"]/g, function ( c ) {
				return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[ c ];
			} );
		};

		return '<!DOCTYPE html><html lang="' + escape( config.lang ) + '"><head><meta charset="utf-8">' +
			'<meta name="viewport" content="width=device-width, initial-scale=1"><base target="_blank">' +
			'<title>' + escape( title ) + '</title>' +
			'<link rel="stylesheet" href="' + escape( a.css ) + '">' +
			'<link rel="stylesheet" href="' + escape( a.hljsLight ) + '" media="(prefers-color-scheme: light)">' +
			'<link rel="stylesheet" href="' + escape( a.hljsDark ) + '" media="(prefers-color-scheme: dark)">' +
			'</head><body><main class="bkae-doc">' + body + '</main></body></html>';
	}

	window.addEventListener( 'resize', function () {
		el.panes.dataset.view = effectiveView();
	} );

	/* -------------------------------------------------------------- Editor */

	var editor = ( function () {
		var CM = ( window.wp && window.wp.CodeMirror ) || window.CodeMirror;
		var loading = false;
		var instance = null;

		function modeFor( type ) {
			return 'markdown' === type ? 'gfm' : 'htmlmixed';
		}

		if ( CM && CM.fromTextArea ) {
			instance = CM.fromTextArea( el.textarea, {
				mode: 'htmlmixed',
				lineNumbers: true,
				lineWrapping: true,
				indentUnit: 2,
				tabSize: 2,
				indentWithTabs: false,
				styleActiveLine: true,
				matchBrackets: true,
				autoCloseBrackets: false,
				autoCloseTags: false,
				inputStyle: 'contenteditable',
				spellcheck: false,
				// Ctrl/Cmd+S is taken by the document's own key handler.
				extraKeys: {
					Tab: function ( cm ) {
						if ( cm.somethingSelected() ) {
							cm.indentSelection( 'add' );
						} else {
							cm.replaceSelection( '  ', 'end' );
						}
					}
				}
			} );

			instance.on( 'change', function () {
				if ( ! loading ) {
					onEdit( instance.getValue() );
				}
			} );

			return {
				load: function ( content, type ) {
					loading = true;
					instance.setOption( 'mode', modeFor( type ) );
					instance.setValue( content );
					instance.clearHistory();
					instance.setCursor( 0, 0 );
					loading = false;
				},
				focus: function () {
					instance.focus();
				},
				refresh: function () {
					window.requestAnimationFrame( function () {
						instance.refresh();
					} );
				}
			};
		}

		el.textarea.classList.add( 'is-plain' );
		el.textarea.addEventListener( 'input', function () {
			if ( ! loading ) {
				onEdit( el.textarea.value );
			}
		} );

		return {
			load: function ( content ) {
				loading = true;
				el.textarea.value = content;
				loading = false;
			},
			focus: function () {
				el.textarea.focus();
			},
			refresh: function () {}
		};
	}() );

	/* ------------------------------------------------------------- Dialogs */

	var dialogResolve = null;

	function ask( options ) {
		return new Promise( function ( resolve ) {
			var form = make( 'form', { method: 'dialog', class: 'bkae-dialog__form' } );
			var focusTarget = null;

			form.appendChild( make( 'h2', { class: 'bkae-dialog__title', id: 'bkae-dialog-title', text: options.title } ) );

			if ( options.text ) {
				form.appendChild( make( 'p', { class: 'bkae-dialog__text', text: options.text } ) );
			}

			if ( options.body ) {
				form.appendChild( options.body );
				focusTarget = options.body.querySelector( 'input, select, button' );
			}

			var error = make( 'p', { class: 'bkae-dialog__error', role: 'alert', hidden: true } );
			form.appendChild( error );

			var actions = make( 'div', { class: 'bkae-dialog__actions' } );

			options.buttons.forEach( function ( button ) {
				var node = make( 'button', {
					type: button.primary ? 'submit' : 'button',
					class: 'bkae-button' + ( button.primary ? ' bkae-button--primary' : '' ) + ( button.danger ? ' bkae-button--danger' : '' ),
					text: button.label,
					onclick: button.primary ? null : function () {
						finish( button.value );
					}
				} );

				if ( button.primary && ! focusTarget ) {
					focusTarget = node;
				}

				actions.appendChild( node );
			} );

			form.appendChild( actions );

			form.addEventListener( 'submit', function ( event ) {
				event.preventDefault();

				var primary = options.buttons.filter( function ( button ) {
					return button.primary;
				} )[ 0 ];

				var value = options.collect ? options.collect() : primary.value;
				var problem = options.validate ? options.validate( value ) : '';

				if ( problem ) {
					error.textContent = problem;
					error.hidden = false;
					return;
				}

				finish( value );
			} );

			el.dialog.replaceChildren( form );
			el.dialog.setAttribute( 'aria-labelledby', 'bkae-dialog-title' );
			dialogResolve = finish;

			function finish( value ) {
				dialogResolve = null;

				if ( el.dialog.open ) {
					el.dialog.close();
				}

				resolve( value );
			}

			closeMenu();
			el.dialog.showModal();

			if ( focusTarget ) {
				focusTarget.focus();

				if ( focusTarget.select ) {
					focusTarget.select();
				}
			}
		} );
	}

	el.dialog.addEventListener( 'cancel', function ( event ) {
		event.preventDefault();

		if ( dialogResolve ) {
			dialogResolve( null );
		}
	} );

	function askName( options ) {
		var input = make( 'input', {
			type: 'text',
			class: 'bkae-input',
			id: 'bkae-name',
			maxlength: '120',
			autocomplete: 'off',
			spellcheck: 'false',
			required: true
		} );
		var select = null;
		var body = make( 'div', { class: 'bkae-fields' } );

		input.value = options.withType ? baseOf( options.value ) : options.value;

		body.appendChild( make( 'label', { class: 'bkae-field' }, [
			make( 'span', { class: 'bkae-field__label', text: options.label } ),
			input
		] ) );

		if ( options.withType ) {
			var initial = typeOf( options.value ) || 'markdown';

			select = make( 'select', { class: 'bkae-input', id: 'bkae-type' }, [
				make( 'option', { value: 'md', text: t.typeMarkdown, selected: 'markdown' === initial } ),
				make( 'option', { value: 'html', text: t.typeHtml, selected: 'html' === initial } )
			] );

			body.appendChild( make( 'label', { class: 'bkae-field' }, [
				make( 'span', { class: 'bkae-field__label', text: t.type } ),
				select
			] ) );

			// Typing "notes.html" picks the type as well.
			input.addEventListener( 'input', function () {
				var type = typeOf( input.value.trim() );

				if ( type ) {
					select.value = 'markdown' === type ? 'md' : 'html';
				}
			} );
		}

		return ask( {
			title: options.title,
			body: body,
			buttons: [
				{ label: t.cancel, value: null },
				{ label: options.confirm, primary: true }
			],
			collect: function () {
				var name = input.value.replace( /[\u0000-\u001f\u007f/\\]+/g, '' ).replace( /\s+/g, ' ' ).trim();

				if ( select && name ) {
					var extension = 'md' === select.value ? '.md' : '.html';
					var type = typeOf( name );

					if ( type && ( 'markdown' === type ) === ( 'md' === select.value ) ) {
						return name;
					}

					name = ( type ? baseOf( name ) : name ) + extension;
				}

				return name;
			},
			validate: function ( name ) {
				if ( ! name || '.' === name || '..' === name ) {
					return options.withType ? t.fileNameMissing : t.folderNameMissing;
				}

				if ( -1 !== siblingsOf( options.parent, options.except ).indexOf( name.toLowerCase() ) ) {
					return format( t.nameTaken, name );
				}

				return '';
			}
		} );
	}

	function askFolder( options ) {
		var list = make( 'ul', { class: 'bkae-picker', role: 'listbox', 'aria-label': t.folders } );
		var chosen = options.current;

		function addOption( id, label, depth ) {
			var disabled = null !== options.exclude && ( id === options.exclude || isInside( id, options.exclude ) );
			var button = make( 'button', {
				type: 'button',
				class: 'bkae-picker__option',
				role: 'option',
				style: '--level:' + depth,
				'aria-selected': id === chosen ? 'true' : 'false',
				disabled: disabled,
				'data-id': String( id ),
				onclick: function () {
					chosen = id;
					list.querySelectorAll( '[role="option"]' ).forEach( function ( other ) {
						other.setAttribute( 'aria-selected', other === button ? 'true' : 'false' );
					} );
				}
			}, [ icon( id ? 'folder' : 'home' ), make( 'span', { text: label } ) ] );

			list.appendChild( make( 'li', {}, [ button ] ) );

			if ( disabled && id ) {
				return;
			}

			childrenOf( id ).forEach( function ( item ) {
				if ( ! ( 'type' in item ) ) {
					addOption( item.id, item.name, depth + 1 );
				}
			} );
		}

		addOption( 0, t.topLevel, 0 );

		return ask( {
			title: options.title,
			body: list,
			buttons: [
				{ label: t.cancel, value: null },
				{ label: t.moveHere, primary: true }
			],
			collect: function () {
				return chosen;
			},
			validate: function ( id ) {
				return id === options.current ? t.sameFolder : '';
			}
		} );
	}

	/* ---------------------------------------------------------------- Menu */

	var menuOpener = null;

	function openMenu( opener, actions ) {
		closeMenu();

		el.menu.replaceChildren();

		actions.forEach( function ( action ) {
			if ( action.separator ) {
				el.menu.appendChild( make( 'li', { role: 'separator', class: 'bkae-menu__separator' } ) );
				return;
			}

			el.menu.appendChild( make( 'li', { role: 'none' }, [
				make( 'button', {
					type: 'button',
					role: 'menuitem',
					class: 'bkae-menu__item' + ( action.danger ? ' is-danger' : '' ),
					tabindex: '-1',
					onclick: function () {
						closeMenu();
						action.run();
					}
				}, [ icon( action.icon ), make( 'span', { text: action.label } ) ] )
			] ) );
		} );

		var box = opener.getBoundingClientRect();

		el.menu.hidden = false;

		var width = el.menu.offsetWidth;
		var height = el.menu.offsetHeight;
		var left = Math.min( box.right - width, window.innerWidth - width - 8 );
		var top = box.bottom + 4;

		if ( top + height > window.innerHeight - 8 ) {
			top = Math.max( 8, box.top - height - 4 );
		}

		el.menu.style.left = Math.max( 8, left ) + 'px';
		el.menu.style.top = top + 'px';

		menuOpener = opener;
		opener.setAttribute( 'aria-expanded', 'true' );

		var first = el.menu.querySelector( '[role="menuitem"]' );

		if ( first ) {
			first.focus();
		}
	}

	function closeMenu( restoreFocus ) {
		if ( el.menu.hidden ) {
			return;
		}

		el.menu.hidden = true;

		if ( menuOpener ) {
			menuOpener.setAttribute( 'aria-expanded', 'false' );

			if ( restoreFocus ) {
				menuOpener.focus();
			}
		}

		menuOpener = null;
	}

	el.menu.addEventListener( 'keydown', function ( event ) {
		var items = Array.prototype.slice.call( el.menu.querySelectorAll( '[role="menuitem"]' ) );
		var index = items.indexOf( document.activeElement );

		if ( 'Escape' === event.key || 'Tab' === event.key ) {
			event.preventDefault();
			closeMenu( true );
		} else if ( 'ArrowDown' === event.key ) {
			event.preventDefault();
			items[ ( index + 1 ) % items.length ].focus();
		} else if ( 'ArrowUp' === event.key ) {
			event.preventDefault();
			items[ ( index - 1 + items.length ) % items.length ].focus();
		}
	} );

	document.addEventListener( 'pointerdown', function ( event ) {
		if ( ! el.menu.hidden && ! el.menu.contains( event.target ) && event.target !== menuOpener && ! ( menuOpener && menuOpener.contains( event.target ) ) ) {
			closeMenu();
		}
	} );

	window.addEventListener( 'blur', function () {
		closeMenu();
	} );

	/* --------------------------------------------------------------- Trash */

	function renderTrash() {
		var items = [];

		state.folders.forEach( function ( folder ) {
			if ( folder.trashed && ! folder.trashedWith ) {
				items.push( folder );
			}
		} );

		state.artifacts.forEach( function ( artifact ) {
			if ( artifact.trashed && ! artifact.trashedWith ) {
				items.push( artifact );
			}
		} );

		items.sort( function ( a, b ) {
			return a.name.localeCompare( b.name, config.lang );
		} );

		el.trashButton.querySelector( '.bkae-count' ).textContent = items.length ? String( items.length ) : '';

		var list = make( 'ul', { class: 'bkae-trash__list' } );

		items.forEach( function ( item ) {
			var isFile = 'type' in item;
			var inside = 0;

			if ( ! isFile ) {
				state.folders.forEach( function ( other ) {
					inside += other.trashedWith === item.id ? 1 : 0;
				} );
				state.artifacts.forEach( function ( other ) {
					inside += other.trashedWith === item.id ? 1 : 0;
				} );
			}

			list.appendChild( make( 'li', { class: 'bkae-trash__item' }, [
				icon( isFile ? ( 'markdown' === item.type ? 'file-md' : 'file-html' ) : 'folder' ),
				make( 'span', { class: 'bkae-trash__name' }, [
					make( 'span', { text: item.name } ),
					make( 'small', { text: ( item.parent && state.folders.get( item.parent ) ? folderPath( item.parent ) : t.topLevel ) + ( inside ? ' · ' + format( t.itemsInside, inside ) : '' ) } )
				] ),
				make( 'button', {
					type: 'button',
					class: 'bkae-button bkae-button--small',
					text: t.restore,
					'aria-label': format( t.restoreItem, item.name ),
					onclick: function () {
						restoreItem( item.id );
					}
				} )
			] ) );
		} );

		el.trashList.replaceChildren(
			make( 'p', { class: 'bkae-trash__note', text: items.length ? t.trashNote : t.trashEmpty } ),
			list
		);
	}

	function toggleTrash( open ) {
		state.trashOpen = undefined === open ? ! state.trashOpen : open;
		el.tree.hidden = state.trashOpen;
		el.trashList.hidden = ! state.trashOpen;
		root.classList.toggle( 'is-trash-open', state.trashOpen );
		el.trashButton.setAttribute( 'aria-pressed', state.trashOpen ? 'true' : 'false' );
		el.trashButton.querySelector( '.bkae-trash-toggle__label' ).textContent = state.trashOpen ? t.backToFiles : t.trash;
	}

	/* ------------------------------------------------------- Phone sidebar */

	function openSide() {
		root.classList.add( 'is-side-open' );
		el.overlay.hidden = false;

		var focus = el.side.querySelector( '.bkae-row__main[tabindex="0"]' ) || el.side.querySelector( 'button' );

		if ( focus ) {
			focus.focus();
		}
	}

	function closeSide() {
		if ( root.classList.contains( 'is-side-open' ) ) {
			root.classList.remove( 'is-side-open' );
			el.overlay.hidden = true;
		}
	}

	el.overlay.addEventListener( 'click', closeSide );

	/* -------------------------------------------------------------- Status */

	var toastTimer = 0;

	function toast( message, isError ) {
		el.toast.textContent = message;
		el.toast.classList.toggle( 'is-error', !! isError );
		el.toast.hidden = false;

		window.clearTimeout( toastTimer );
		toastTimer = window.setTimeout( function () {
			el.toast.hidden = true;
		}, isError ? 8000 : 3500 );
	}

	function fail( error ) {
		if ( error ) {
			toast( error.message || t.error, true );
		}
	}

	function setBusy( busy ) {
		root.classList.toggle( 'is-busy', busy );
		root.setAttribute( 'aria-busy', busy ? 'true' : 'false' );
	}

	/* ------------------------------------------------------------- Buttons */

	root.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '[data-action], [data-view]' );

		if ( ! button || button.disabled ) {
			return;
		}

		if ( button.dataset.view ) {
			setView( button.dataset.view );
			return;
		}

		var file = state.current;

		switch ( button.dataset.action ) {
			case 'new-file':
				newFile();
				break;
			case 'new-folder':
				newFolder();
				break;
			case 'import':
				pickFiles();
				break;
			case 'toggle-trash':
				toggleTrash();
				break;
			case 'open-side':
				openSide();
				break;
			case 'close-side':
				closeSide();
				break;
			case 'save':
				save( false );
				break;
			case 'copy':
				copyLink( file && file.url );
				break;
			case 'open':
				if ( file && file.url ) {
					window.open( file.url, '_blank', 'noopener' );
				}
				break;
			case 'download':
				download();
				break;
			case 'file-menu':
				if ( file ) {
					openMenu( button, currentActions() );
				}
				break;
		}
	} );

	function currentActions() {
		var file = state.current;
		var item = file.isNew ? file : state.artifacts.get( file.id );
		var actions = [
			{ label: t.rename, icon: 'pencil', run: function () {
				renameFile( item );
			} }
		];

		if ( ! file.isNew ) {
			actions.push( { label: t.move, icon: 'move', run: function () {
				chooseMove( 'artifact', item );
			} } );
			actions.push( { separator: true } );
			actions.push( { label: t.trashAction, icon: 'trash', danger: true, run: function () {
				trashItem( 'artifact', item );
			} } );
		} else {
			actions.push( { separator: true } );
			actions.push( { label: t.discardNew, icon: 'trash', danger: true, run: function () {
				file.dirty = false;
				setCurrent( null );
			} } );
		}

		return actions;
	}

	document.addEventListener( 'keydown', function ( event ) {
		if ( ( event.ctrlKey || event.metaKey ) && ! event.altKey && 's' === event.key.toLowerCase() ) {
			event.preventDefault();
			save( false );
		}

		if ( 'Escape' === event.key && root.classList.contains( 'is-side-open' ) && ! el.dialog.open ) {
			closeSide();
		}
	} );

	window.addEventListener( 'beforeunload', function ( event ) {
		if ( state.current && state.current.dirty ) {
			event.preventDefault();
			event.returnValue = '';
		}
	} );

	/* ---------------------------------------------------------------- Boot */

	applyView();
	showCurrent();
	setBusy( true );

	refresh().then( function () {
		var match = /^#artifact-(\d+)$/.exec( window.location.hash );
		var id = match ? parseInt( match[ 1 ], 10 ) : 0;
		var artifact = id ? state.artifacts.get( id ) : null;

		if ( artifact && ! artifact.trashed ) {
			return openArtifact( id, true );
		}
	} ).catch( fail ).then( function () {
		setBusy( false );
		root.classList.add( 'is-ready' );
	} );
}() );
