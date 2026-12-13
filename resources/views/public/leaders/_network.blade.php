<div class="leader-network">

    <div class="network-header">
        <div>
            <span class="eyebrow">LEADERSHIP NETWORK</span>
            <p>
                Political network of leader based on shared work and educational history.
            </p>
        </div>

        <div class="network-stat">
            <strong>{{ $networkAvailable ? number_format($networkConnectionCount) : '—' }}</strong>
            <span>Direct connections</span>
        </div>
    </div>

    @if ($networkAvailable)
    <div class="network-toolbar">

        <form method="GET" action="{{ route('public.leaders.show', ['leader' => $profile->leader_id]) }}"
            class="network-filter">

            <label for="network-min-score">
                Minimum relationship score
            </label>

            <select name="min_score" id="network-min-score" onchange="this.form.submit()">
                @foreach ([4, 5, 8, 9, 12, 13, 17, 21] as $score)
                    <option value="{{ $score }}" {{ (int) $minScore === $score ? 'selected' : '' }}>
                        {{ $score }}+
                    </option>
                @endforeach
            </select>

        </form>

        <div class="network-actions">
            <button type="button" id="network-fit">
                Fit graph
            </button>

            <button type="button" id="network-reset">
                Reset
            </button>
        </div>

    </div>

@endif

    <div class="network-layout">

        <div id="cpc-leader-network" role="img"
            aria-label="Interactive network graph showing this leader's direct relationships">
            @unless ($networkAvailable)
                <div class="network-unavailable-message">
                    <span class="eyebrow">NETWORK VISUALISATION</span>
                    <h3>Feature currently under development</h3>
                    <p>Feature is currently under development for this particular leader.</p>
                </div>
            @endunless
        </div>

        <aside class="network-details">
            <div id="network-detail-content">

                <div class="network-detail-name">
                    {{ $networkAvailable ? ($profile->english_name ?: $profile->leader_id) : '—' }}
                </div>

                <div class="network-detail-position">
                    {{ $networkAvailable ? ($profile->current_position ?: '—') : '—' }}
                </div>

                <div class="network-detail-block">
                    <strong>Selected leader</strong>
                    <p>
                        {{ $networkAvailable ? "This is the centre of the current network view." : "—" }}
                    </p>
                </div>

            </div>

        </aside>

    </div>

    @if ($networkAvailable)
    <div class="network-legend">

        <span>
            <i class="legend-dot central"></i>
            Selected leader
        </span>

        <span>
            <i class="legend-dot connected"></i>
            Connected leader
        </span>

        <span>
            <i class="legend-line"></i>
            Stronger relationship
        </span>

    </div>
    @endif

</div>

<style>
    .leader-network {
        margin-top: 10px;
    }

    .network-header {
        display: flex;
        justify-content: space-between;
        gap: 30px;
        align-items: flex-start;
        margin-bottom: 20px;
    }

    .network-header h2 {
        margin: 4px 0 6px;
    }

    .network-header p {
        color: #687386;
        margin: 0;
        max-width: 700px;
    }

    .network-stat {
        min-width: 150px;
        text-align: right;
    }

    .network-stat strong {
        display: block;
        font-size: 30px;
        line-height: 1;
        color: #173b61;
    }

    .network-stat span {
        display: block;
        margin-top: 6px;
        color: #718096;
        font-size: 12px;
    }

    .network-toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        flex-wrap: wrap;
        padding: 12px 15px;
        background: #f8fafc;
        border: 1px solid #e5eaf1;
        border-radius: 10px 10px 0 0;
    }

    .network-filter {
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 0;
    }

    .network-filter label {
        font-size: 13px;
        font-weight: 600;
    }

    .network-filter select {
        border: 1px solid #d8dee8;
        border-radius: 6px;
        padding: 6px 30px 6px 9px;
        background: #fff;
    }

    .network-actions {
        display: flex;
        gap: 8px;
    }

    .network-actions button {
        border: 1px solid #d8dee8;
        background: #fff;
        border-radius: 6px;
        padding: 6px 10px;
        font-size: 12px;
        cursor: pointer;
    }

    .network-layout {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 290px;
        min-height: 580px;
        border: 1px solid #e5eaf1;
        border-top: 0;
        background: #fff;
        overflow: hidden;
    }

    #cpc-leader-network {
        width: 100%;
        min-height: 580px;
        background:
            radial-gradient(circle at center,
                #ffffff 0,
                #f8fafc 78%);
    }

    .network-details {
        border-left: 1px solid #e5eaf1;
        padding: 20px;
    }

    .network-details h3 {
        font-size: 14px;
        margin: 0 0 8px;
    }

    .network-help {
        color: #718096;
        font-size: 12px;
        line-height: 1.5;
    }

    .network-detail-name {
        font-size: 17px;
        font-weight: 750;
        margin-top: 20px;
    }

    .network-detail-position {
        color: #718096;
        font-size: 12px;
        margin-top: 4px;
    }

    .network-detail-score {
        font-size: 30px;
        font-weight: 800;
        color: #173b61;
        margin-top: 15px;
    }

    .network-detail-label {
        color: #718096;
        font-size: 10px;
        text-transform: uppercase;
        letter-spacing: .06em;
    }

    .network-detail-block {
        border-top: 1px solid #edf0f4;
        padding-top: 12px;
        margin-top: 12px;
    }

    .network-detail-block strong {
        display: block;
        font-size: 12px;
        margin-bottom: 5px;
    }

    .network-detail-block p {
        font-size: 12px;
        color: #596579;
        line-height: 1.55;
        margin: 0;
        white-space: pre-wrap;
    }

    .network-detail-block a {
        display: inline-block;
        margin-top: 5px;
    }

    .network-legend {
        display: flex;
        gap: 22px;
        flex-wrap: wrap;
        margin-top: 12px;
        color: #667085;
        font-size: 12px;
    }

    .legend-dot {
        display: inline-block;
        width: 10px;
        height: 10px;
        border-radius: 50%;
        margin-right: 6px;
    }

    .legend-dot.central {
        background: #173b61;
    }

    .legend-dot.connected {
        background: #2b9a8f;
    }

    .legend-line {
        display: inline-block;
        width: 25px;
        border-top: 4px solid #93a4b8;
        margin: 0 6px 3px 0;
    }

    @media(max-width:900px) {

        .network-layout {
            grid-template-columns: 1fr;
        }

        .network-details {
            border-left: 0;
            border-top: 1px solid #e5eaf1;
        }

        .network-header {
            flex-direction: column;
        }

        .network-stat {
            text-align: left;
        }

    }

    @media(max-width:600px) {

        #cpc-leader-network {
            min-height: 450px;
        }

        .network-toolbar {
            align-items: flex-start;
        }

        .network-filter {
            flex-wrap: wrap;
        }

    }
</style>

<script src="https://cdn.jsdelivr.net/npm/cytoscape@3.30.4/dist/cytoscape.min.js"></script>

<script>
    document.addEventListener('DOMContentLoaded', function() {

        const graphData = @json($networkElements);

        const centralId = @json((string) $profile->leader_id);

        const graphEl = document.getElementById('cpc-leader-network');

        const detailEl = document.getElementById('network-detail-content');

        if (!graphEl) {
            return;
        }

        if (!@json($networkAvailable)) {
            return;
        }

        if (!window.cytoscape) {

            graphEl.innerHTML =
                '<div style="padding:20px;color:#b42318">' +
                'The network graph library could not be loaded.' +
                '</div>';

            return;
        }

        if (!graphData.edges.length) {

            graphEl.innerHTML =
                '<div style="padding:30px;color:#667085">' +
                'No relationships were found for this leader at the selected minimum score.' +
                '</div>';

            return;
        }

        const cy = cytoscape({

            container: graphEl,

            elements: [
                ...graphData.nodes,
                ...graphData.edges
            ],

            minZoom: 0.15,
            maxZoom: 3,
            wheelSensitivity: 0.2,

            style: [{
                    selector: 'node',
                    style: {
                        'width': 'data(size)',
                        'height': 'data(size)',
                        'background-color': '#2b9a8f',
                        'border-width': 2,
                        'border-color': '#ffffff',
                        'label': 'data(name)',
                        'color': '#263548',
                        'font-size': 10,
                        'font-weight': 600,
                        'text-wrap': 'wrap',
                        'text-max-width': 105,
                        'text-valign': 'bottom',
                        'text-halign': 'center',
                        'text-margin-y': 7,
                        'overlay-opacity': 0
                    }
                },

                {
                    selector: 'node[?isCentral]',
                    style: {
                        'background-color': '#173b61',
                        'border-color': '#c6a44a',
                        'border-width': 4,
                        'color': '#173b61',
                        'font-size': 13,
                        'font-weight': 800,
                        'z-index': 10
                    }
                },

                {
                    selector: 'edge',
                    style: {
                        'width': 'data(width)',
                        'line-color': '#aab8c8',
                        'curve-style': 'bezier',
                        'opacity': 0.72,
                        'target-arrow-shape': 'none'
                    }
                },

                {
                    selector: 'edge:selected',
                    style: {
                        'line-color': '#c49a36',
                        'opacity': 1
                    }
                },

                {
                    selector: 'node:selected',
                    style: {
                        'border-color': '#c49a36',
                        'border-width': 4
                    }
                }
            ],

            layout: {
                name: 'concentric',

                concentric: function(node) {
                    return node.id() === centralId ? 100 : 1;
                },

                levelWidth: function() {
                    return 1;
                },

                minNodeSpacing: 28,
                padding: 55,
                animate: false
            }

        });

        function escapeHtml(value) {

            return String(value).replace(
                /[&<>"']/g,
                function(char) {

                    return {
                        '&': '&amp;',
                        '<': '&lt;',
                        '>': '&gt;',
                        '"': '&quot;',
                        "'": '&#039;'
                    } [char];

                }
            );

        }

        function addDetailBlock(title, value) {

            if (
                value === null ||
                value === undefined ||
                value === ''
            ) {
                return '';
            }

            return (
                '<div class="network-detail-block">' +
                '<strong>' +
                escapeHtml(title) +
                '</strong>' +
                '<p>' +
                escapeHtml(String(value)) +
                '</p>' +
                '</div>'
            );

        }

        function addEvidenceDetailsBlock(value) {

            if (
                value === null ||
                value === undefined ||
                value === ''
            ) {
                return '';
            }

            return (
                '<div class="network-detail-block evidence-details-block">' +
                '<strong>Evidence details</strong>' +
                '<p class="evidence-details-text">' +
                escapeHtml(String(value)) +
                '</p>' +
                '<button type="button" class="evidence-read-more" aria-expanded="false">' +
                'Read more' +
                '</button>' +
                '</div>'
            );

        }

        function showNode(node) {

            const d = node.data();

            const profileUrl =
                '/leaders/' +
                encodeURIComponent(d.id);

            detailEl.innerHTML =

                '<div class="network-detail-name">' +
                escapeHtml(d.name || d.id) +
                '</div>' +

                (
                    d.chineseName ?
                    '<div class="network-detail-position">' +
                    escapeHtml(d.chineseName) +
                    '</div>' :
                    ''
                ) +

                addDetailBlock(
                    'Current position',
                    d.position
                ) +

                addDetailBlock(
                    'Rank',
                    d.rank
                ) +

                (
                    d.isCentral

                    ?
                    '<div class="network-detail-block">' +
                    '<strong>Selected leader</strong>' +
                    '<p>This is the centre of the current network view.</p>' +
                    '</div>'

                    :
                    '<div class="network-detail-block">' +
                    '<a class="btn btn-sm btn-primary" href="' +
                    profileUrl +
                    '">' +
                    'Open leader profile' +
                    '</a>' +
                    '</div>'
                );

        }

        function showEdge(edge) {

            const d = edge.data();

            detailEl.innerHTML =

                '<div class="network-detail-label">' +
                'Relationship score' +
                '</div>' +

                '<div class="network-detail-score">' +
                Number(d.score).toLocaleString() +
                '</div>' +

                addDetailBlock(
                    'Total evidence records',
                    d.totalEvidence
                ) +

                addDetailBlock(
                    'Career evidence records',
                    d.careerEvidence
                ) +

                addDetailBlock(
                    'Education evidence records',
                    d.educationEvidence
                ) +

                addEvidenceDetailsBlock(
                    d.evidenceDetails
                );

            const evidenceToggle = detailEl.querySelector('.evidence-read-more');

            if (evidenceToggle) {
                evidenceToggle.addEventListener('click', function() {
                    const evidenceText = detailEl.querySelector('.evidence-details-text');
                    const expanded = evidenceText.classList.toggle('is-expanded');

                    evidenceToggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
                    evidenceToggle.textContent = expanded ? 'Read less' : 'Read more';
                });
            }

        }

        cy.on(
            'tap',
            'node',
            function(event) {
                showNode(event.target);
            }
        );

        cy.on(
            'tap',
            'edge',
            function(event) {
                showEdge(event.target);
            }
        );

        document
            .getElementById('network-fit')
            .addEventListener('click', function() {

                cy.fit(undefined, 55);

            });

        document
            .getElementById('network-reset')
            .addEventListener('click', function() {

                cy.layout({

                    name: 'concentric',

                    concentric: function(node) {
                        return node.id() === centralId ?
                            100 :
                            1;
                    },

                    levelWidth: function() {
                        return 1;
                    },

                    minNodeSpacing: 28,
                    padding: 55,
                    animate: true

                }).run();

                cy.fit(undefined, 55);

                showNode(
                    cy.getElementById(centralId)
                );

            });

        cy.ready(function() {

            cy.fit(undefined, 55);

            showNode(
                cy.getElementById(centralId)
            );

        });

    });
</script>

<style>
.network-unavailable-message{min-height:580px;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:35px;background:radial-gradient(circle at center,#fff 0,#f8fafc 78%)}
.network-unavailable-message h3{font:600 27px/1.25 var(--serif);color:#17283e;margin:13px 0 8px}
.network-unavailable-message p{font-size:15px;line-height:1.65;color:#697586;max-width:520px;margin:0}
@media(max-width:600px){.network-unavailable-message{min-height:450px;padding:22px}.network-unavailable-message h3{font-size:22px}.network-unavailable-message p{font-size:13px}}
</style>
