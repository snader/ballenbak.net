/* global jQuery */
(function ($) {
    'use strict';

    var csrfToken = $('meta[name="csrf-token"]').attr('content') || '';

    $.ajaxSetup({
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-Token': csrfToken
        }
    });

    function insertAtCursor(textarea, before, after) {
        var el = textarea;
        var start = el.selectionStart || 0;
        var end = el.selectionEnd || 0;
        var val = el.value;
        var selected = val.substring(start, end);
        var replacement = before + selected + (after || '');
        el.value = val.substring(0, start) + replacement + val.substring(end);
        var cursorPos = start + before.length + selected.length + (after && selected.length === 0 ? 0 : (after || '').length);
        el.focus();
        el.setSelectionRange(cursorPos, cursorPos);
    }

    function setStatus($el, type, msg) {
        $el.removeClass('is-ok is-error').addClass(type === 'ok' ? 'is-ok' : 'is-error').text(msg);
    }

    $(function () {
        // 1. Mobiel menu
        $('#js-mobile-toggle').on('click', function () {
            var $nav = $('#js-topnav');
            var open = $nav.toggleClass('is-open').hasClass('is-open');
            $(this).attr('aria-expanded', open ? 'true' : 'false');
        });

        // 2. Graceful fallback voor dode externe archiefafbeeldingen uit 2001-2006
        $('img.bb-inline-img').on('error', function () {
            var name = $(this).data('fallback') || 'archief-afbeelding';
            $(this).replaceWith(
                $('<span class="bb-missing-img">').text('[externe archiefafbeelding niet meer online: ' + name + ']')
            );
        });

        // 3. Headlines aantal wisselen via jQuery AJAX ("Laat X items tegelijk zien")
        $('#js-headlines-limit').on('change', function () {
            var limit = $(this).val();
            var $container = $('#js-headlines-container');
            $container.css('opacity', '0.5');

            $.getJSON('/api/headlines', { items: limit })
                .done(function (res) {
                    if (res && res.ok && res.html) {
                        $container.html(res.html);
                    }
                })
                .fail(function () {
                    window.location.href = '/?items=' + encodeURIComponent(limit);
                })
                .always(function () {
                    $container.css('opacity', '1');
                });
        });

        // 4. Peiling stemmen via AJAX
        $(document).on('submit', '.js-poll-form', function (e) {
            e.preventDefault();
            var $form = $(this);
            var $status = $form.find('.js-poll-status');
            var $btn = $form.find('button[type="submit"]').prop('disabled', true);

            $.ajax({
                url: $form.attr('action'),
                method: 'POST',
                dataType: 'json',
                data: $form.serialize()
            })
                .done(function (res) {
                    if (res && res.ok && res.html) {
                        $('#js-poll-widget').replaceWith(res.html);
                    } else {
                        setStatus($status, 'error', (res && res.error) || 'Stemmen mislukt.');
                    }
                })
                .fail(function (xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.error) || 'Kon je stem niet opslaan.';
                    setStatus($status, 'error', msg);
                    $btn.prop('disabled', false);
                });
        });

        // 5. Meellijst aanmelden via AJAX
        $('.js-meellijst-form').on('submit', function (e) {
            e.preventDefault();
            var $form = $(this);
            var $status = $form.find('.js-meellijst-status');
            var $btn = $form.find('button[type="submit"]').prop('disabled', true);

            $.ajax({
                url: $form.attr('action'),
                method: 'POST',
                dataType: 'json',
                data: $form.serialize()
            })
                .done(function (res) {
                    setStatus($status, 'ok', res.message || 'Aangemeld!');
                    $form.find('input[type="email"]').val('');
                })
                .fail(function (xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.error) || 'Aanmelden mislukt.';
                    setStatus($status, 'error', msg);
                })
                .always(function () {
                    $btn.prop('disabled', false);
                });
        });

        // 6. BBCode knoppen & klikbare smilies
        $(document).on('click', '.bb-tb-btn', function () {
            var $bar = $(this).closest('.bb-toolbar');
            var target = document.getElementById($bar.data('target'));
            if (!target) {
                return;
            }
            var tag = $(this).data('tag');
            if (tag === 'url') {
                var href = window.prompt('Voer de URL in (bijv. https://ballenbak.net):', 'https://');
                if (href) {
                    insertAtCursor(target, '[url=' + href + ']', '[/url]');
                }
                return;
            }
            insertAtCursor(target, '[' + tag + ']', '[/' + tag + ']');
        });

        $(document).on('click', '.bb-sm-btn', function () {
            var $bar = $(this).closest('.bb-toolbar');
            var target = document.getElementById($bar.data('target'));
            if (!target) {
                return;
            }
            var code = $(this).data('code');
            insertAtCursor(target, ' ' + code + ' ', '');
        });

        // 7. Citeer-knop bij reacties
        $(document).on('click', '.bb-quote-btn', function () {
            var quote = $(this).data('quote') || '';
            var target = document.getElementById('js-reply-textarea');
            if (!target) {
                window.location.hash = 'reageer';
                return;
            }
            target.value = (target.value ? target.value + '\n' : '') + quote;
            target.focus();
            target.scrollIntoView({ behavior: 'smooth', block: 'center' });
        });

        // Negatieve reacties worden standaard ingeklapt.
        $(document).on('click', '.js-negative-toggle', function () {
            var $btn = $(this);
            var $article = $btn.closest('.bb-reaction');
            var $body = $article.find('.bb-reaction-body');
            var open = $btn.attr('aria-expanded') !== 'true';
            $btn.attr('aria-expanded', open ? 'true' : 'false');
            $body.prop('hidden', !open);
        });

        function formatSigned(num) {
            return num > 0 ? '+' + num : String(num);
        }

        function formatBallen(num) {
            return num + (num === 1 ? ' balletje' : ' balletjes');
        }

        // Moderatie met bevestigingsdialoog en zonder paginareload.
        $(document).on('change', '.js-moderate-reaction', function () {
            var $select = $(this);
            var $article = $select.closest('.bb-reaction');
            var prevPoints = parseInt($select.attr('data-prev-points'), 10);
            if (isNaN(prevPoints)) {
                prevPoints = 0;
            }
            var newPoints = parseInt($select.val(), 10);
            if (isNaN(newPoints) || newPoints === prevPoints) {
                return;
            }
            var currentScore = parseInt($article.attr('data-score'), 10);
            if (isNaN(currentScore)) {
                currentScore = 1;
            }
            var delta = newPoints - prevPoints;
            var nextScore = currentScore + delta;

            var message;
            if (prevPoints === 0) {
                message = 'Weet je zeker dat je ' + formatSigned(newPoints) + ' wilt geven? '
                    + 'Deze reactie gaat van ' + formatBallen(currentScore) + ' naar ' + formatBallen(nextScore) + '.';
            } else {
                message = 'Weet je zeker dat je je moderatie wilt wijzigen van ' + formatSigned(prevPoints)
                    + ' naar ' + formatSigned(newPoints) + ' (verschil: ' + formatSigned(delta) + ')? '
                    + 'Deze reactie gaat van ' + formatBallen(currentScore) + ' naar ' + formatBallen(nextScore) + '.';
            }
            if (nextScore < 0) {
                message += ' De reactie wordt standaard ingeklapt.';
            }

            function revertSelect() {
                $select.val(String(prevPoints));
            }

            askConfirm(
                message,
                function () {
                    $select.prop('disabled', true);
                    $.ajax({
                        url: '/api/reactie_modereren',
                        method: 'POST',
                        dataType: 'json',
                        data: {
                            bron: $select.attr('data-bron'),
                            id: $select.attr('data-id'),
                            punten: newPoints
                        }
                    })
                        .done(function (res) {
                            if (!res || !res.ok) {
                                revertSelect();
                                window.alert((res && res.error) || 'Moderatie mislukt.');
                                return;
                            }
                            var score = parseInt(res.score, 10);
                            var savedPoints = parseInt(res.punten, 10);
                            $select.attr('data-prev-points', String(savedPoints)).val(String(savedPoints));
                            $article.attr('data-score', score);
                            var $balls = $article.find('.js-reaction-balls');
                            var meatballUrls = ['/assets/images/meatball1.png', '/assets/images/meatball2.png'];
                            var visible = Math.max(0, Math.min(score, 3));
                            var ballTitle = formatBallen(score);
                            var html = score > 3 ? '<span class="bb-over-three">&gt;</span>' : '';
                            for (var i = 0; i < visible; i++) {
                                var imageUrl = meatballUrls[Math.floor(Math.random() * meatballUrls.length)];
                                html += '<img class="bb-meatball" src="' + imageUrl + '" alt="" aria-hidden="true" title="' + ballTitle + '">';
                            }
                            if (score > 0) {
                                if (!$balls.length) {
                                    $article.find('.bb-reaction-meta > span').first().append(
                                        ' <span class="bb-reaction-balls js-reaction-balls" title="' + ballTitle + '">' + html + '</span>'
                                    );
                                } else {
                                    $balls.attr('title', ballTitle).html(html);
                                }
                            } else {
                                $balls.remove();
                            }

                            var $body = $article.find('.bb-reaction-body');
                            var $toggle = $article.find('.js-negative-toggle');
                            if (score < 0) {
                                if (!$toggle.length) {
                                    $toggle = $('<button type="button" class="bb-negative-toggle js-negative-toggle" aria-expanded="false">Reactie tonen</button>');
                                    $article.find('.bb-reaction-meta').after($toggle);
                                } else {
                                    $toggle.text('Reactie tonen');
                                }
                                $toggle.attr('aria-expanded', 'false');
                                $body.prop('hidden', true);
                                $article.addClass('is-negative-collapsed');
                            } else {
                                $toggle.remove();
                                $body.prop('hidden', false);
                                $article.removeClass('is-negative-collapsed');
                            }
                        })
                        .fail(function (xhr) {
                            revertSelect();
                            window.alert((xhr.responseJSON && xhr.responseJSON.error) || 'Moderatie mislukt.');
                        })
                        .always(function () {
                            $select.prop('disabled', false);
                        });
                },
                {
                    title: 'Moderatie bevestigen',
                    okText: 'Bevestigen',
                    okClass: 'bb-btn-primary',
                    onCancel: revertSelect
                }
            );
        });

        // 8. Reactie plaatsen via AJAX
        $('.js-reaction-form').on('submit', function (e) {
            e.preventDefault();
            var $form = $(this);
            var $status = $form.find('.js-form-status');
            var $btn = $form.find('button[type="submit"]').prop('disabled', true);

            $.ajax({
                url: $form.attr('action'),
                method: 'POST',
                dataType: 'json',
                data: $form.serialize()
            })
                .done(function (res) {
                    if (res && res.ok && res.html) {
                        $('.js-empty-reactions').remove();
                        $('#js-reactions-list').append($(res.html).hide().fadeIn(220));
                        var $count = $('.js-reaction-count');
                        $count.text(parseInt($count.text(), 10) + 1);
                        $form.find('textarea').val('');
                        setStatus($status, 'ok', res.message || 'Geplaatst!');
                    }
                })
                .fail(function (xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.error) || 'Kon reactie niet plaatsen.';
                    setStatus($status, 'error', msg);
                })
                .always(function () {
                    $btn.prop('disabled', false);
                });
        });

        // 9. Onderschrift plaatsen via AJAX
        $('.js-caption-form').on('submit', function (e) {
            e.preventDefault();
            var $form = $(this);
            var $status = $form.find('.js-caption-status');
            var $btn = $form.find('button[type="submit"]').prop('disabled', true);

            $.ajax({
                url: $form.attr('action'),
                method: 'POST',
                dataType: 'json',
                data: $form.serialize()
            })
                .done(function (res) {
                    if (res && res.ok && res.html) {
                        $('.js-empty-captions').remove();
                        var $list = $('#js-captions-list');
                        var $prev = $list.find('.bb-newspaper-headline').first();
                        if ($prev.length) {
                            var prevId = $prev.attr('data-id') || '';
                            var tijd = $prev.attr('data-tijd');
                            var metaText = 'Door ' + ($prev.attr('data-schrijver') || 'Anoniem') + ' - ' + ($prev.attr('data-datum') || '') + (tijd ? ' · ' + tijd : '');
                            var $meta = $('<div class="bb-reaction-meta">').append($('<span>').text(metaText));
                            if ($prev.find('.js-delete-caption').length && prevId) {
                                $meta.append(
                                    $('<button type="button" class="bb-delete-btn js-delete-caption" title="Verwijder dit onderschrift (admin)">')
                                        .attr('data-id', prevId)
                                        .text('Verwijder')
                                );
                            }
                            var $demoted = $('<article class="bb-reaction js-caption-item">')
                                .attr('data-id', prevId)
                                .append($meta)
                                .append($('<div class="bb-reaction-body">').append($('<strong>').text('"' + ($prev.attr('data-tekst') || '') + '"')));
                            $prev.replaceWith($demoted);
                        }
                        $list.prepend($(res.html).hide().fadeIn(220));
                        var $count = $('.js-caption-count');
                        $count.text(parseInt($count.text(), 10) + 1);
                        $form.find('input[name="reactie"]').val('');
                        setStatus($status, 'ok', res.message || 'Onderschrift geplaatst!');
                    }
                })
                .fail(function (xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.error) || 'Kon onderschrift niet plaatsen.';
                    setStatus($status, 'error', msg);
                })
                .always(function () {
                    $btn.prop('disabled', false);
                });
        });

        // Bevestigingsdialoog (echte modal i.p.v. window.confirm, met fallback)
        function askConfirm(message, onConfirm, options) {
            var opts = options || {};
            var title = opts.title || 'Bevestiging';
            var okText = opts.okText || 'Ja, verwijderen';
            var okClass = opts.okClass || 'bb-btn-danger';
            var onCancel = typeof opts.onCancel === 'function' ? opts.onCancel : null;

            var dialog = document.getElementById('js-confirm-dialog');
            if (!dialog || typeof dialog.showModal !== 'function') {
                if (window.confirm(message)) {
                    onConfirm();
                } else if (onCancel) {
                    onCancel();
                }
                return;
            }
            $('#js-confirm-title').text(title);
            $('#js-confirm-message').text(message);
            var $ok = $('#js-confirm-ok')
                .removeClass('bb-btn-danger bb-btn-primary')
                .addClass(okClass)
                .text(okText);
            var $cancel = $('#js-confirm-cancel');
            var settled = false;

            function cleanup() {
                $ok.off('click.bbconfirm');
                $cancel.off('click.bbconfirm');
                $(dialog).off('cancel.bbconfirm click.bbconfirm');
                if (dialog.open) {
                    dialog.close();
                }
            }

            function handleCancel() {
                if (settled) {
                    return;
                }
                settled = true;
                cleanup();
                if (onCancel) {
                    onCancel();
                }
            }

            $ok.off('click.bbconfirm').on('click.bbconfirm', function () {
                if (settled) {
                    return;
                }
                settled = true;
                cleanup();
                onConfirm();
            });
            $cancel.off('click.bbconfirm').on('click.bbconfirm', handleCancel);
            $(dialog).off('cancel.bbconfirm click.bbconfirm')
                .on('cancel.bbconfirm', handleCancel)
                .on('click.bbconfirm', function (e) {
                    if (e.target === dialog) {
                        handleCancel();
                    }
                });

            dialog.showModal();
            $cancel.trigger('focus');
        }

        // 10. Admin: reactie verwijderen
        $(document).on('click', '.js-delete-reaction', function (e) {
            e.preventDefault();
            var $btn = $(this);
            var id = $btn.attr('data-id');
            var bron = $btn.attr('data-bron') || 'reacties';
            var $item = $btn.closest('.bb-reaction');

            askConfirm('Weet je zeker dat je deze reactie wilt verwijderen? Dit kan niet ongedaan worden gemaakt.', function () {
                $btn.prop('disabled', true);
                $.ajax({
                    url: '/api/reactie_verwijder',
                    method: 'POST',
                    dataType: 'json',
                    data: {
                        _csrf: csrfToken,
                        id: id,
                        bron: bron
                    }
                })
                    .done(function (res) {
                        if (res && res.ok) {
                            $item.fadeOut(180, function () {
                                $(this).remove();
                                var $count = $('.js-reaction-count');
                                var next = Math.max(0, parseInt($count.text(), 10) - 1);
                                $count.text(next);
                                if (next === 0) {
                                    $('#js-reactions-list').html('<p class="bb-muted js-empty-reactions">Nog geen reacties. Wees de eerste bal die wat roept!</p>');
                                }
                            });
                        } else {
                            window.alert((res && res.error) || 'Kon reactie niet verwijderen.');
                            $btn.prop('disabled', false);
                        }
                    })
                    .fail(function (xhr) {
                        var msg = (xhr.responseJSON && xhr.responseJSON.error) || 'Kon reactie niet verwijderen.';
                        window.alert(msg);
                        $btn.prop('disabled', false);
                    });
            });
        });

        // 11. Admin: onderschrift verwijderen
        $(document).on('click', '.js-delete-caption', function (e) {
            e.preventDefault();
            var $btn = $(this);
            var id = $btn.attr('data-id');
            var $item = $btn.closest('.js-caption-item');
            var wasHeadline = $item.hasClass('bb-newspaper-headline');

            askConfirm('Weet je zeker dat je dit onderschrift wilt verwijderen? Dit kan niet ongedaan worden gemaakt.', function () {
                $btn.prop('disabled', true);
                $.ajax({
                    url: '/api/onderschrift_verwijder',
                    method: 'POST',
                    dataType: 'json',
                    data: {
                        _csrf: csrfToken,
                        id: id
                    }
                })
                    .done(function (res) {
                        if (res && res.ok) {
                            if (wasHeadline) {
                                window.location.reload();
                                return;
                            }
                            $item.fadeOut(180, function () {
                                $(this).remove();
                                var $count = $('.js-caption-count');
                                $count.text(Math.max(0, parseInt($count.text(), 10) - 1));
                            });
                        } else {
                            window.alert((res && res.error) || 'Kon onderschrift niet verwijderen.');
                            $btn.prop('disabled', false);
                        }
                    })
                    .fail(function (xhr) {
                        var msg = (xhr.responseJSON && xhr.responseJSON.error) || 'Kon onderschrift niet verwijderen.';
                        window.alert(msg);
                        $btn.prop('disabled', false);
                    });
            });
        });
    });
})(jQuery);
