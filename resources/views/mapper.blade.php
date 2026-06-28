<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>SaaS Content Connector</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen p-8 text-gray-900">
    
    <div class="max-w-4xl mx-auto bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <div class="border-b pb-4 mb-6">
            <h1 class="text-2xl font-bold">Content Connector Setup</h1>
            <p class="text-sm text-gray-500">Map incoming SaaS articles to your local database.</p>
        </div>

        <div class="mb-6">
            <label class="block text-sm font-medium mb-1">Target Table (Where should articles be saved?)</label>
            <select id="table-select" class="w-full border rounded-md p-2 bg-gray-50">
                <option value="">-- Select a Table --</option>
                @foreach($tables as $table)
                    <option value="{{ $table }}" {{ (isset($currentMappings['title']) && $currentMappings['title']->local_table === $table) ? 'selected' : '' }}>
                        {{ $table }}
                    </option>
                @endforeach
            </select>
        </div>

        <div id="mapping-container" style="display: none;" class="space-y-4">
            <div class="grid grid-cols-12 gap-4 font-semibold text-sm text-gray-500 mb-2 border-b pb-2">
                <div class="col-span-4">Incoming SaaS Data</div>
                <div class="col-span-4">Your Local Column</div>
                <div class="col-span-4">Fallback Default Value</div>
            </div>

            <form id="mapping-form" class="space-y-4">
                @foreach($requiredFields as $saasKey => $label)
                    @php 
                        $current = $currentMappings[$saasKey] ?? null; 
                    @endphp
                    <div class="grid grid-cols-12 gap-4 items-center mapping-row" data-saas-field="{{ $saasKey }}">
                        <div class="col-span-4 font-medium">{{ $label }}</div>
                        <div class="col-span-4">
                            <select name="column_{{ $saasKey }}" class="w-full border rounded-md p-2 text-sm column-select" data-selected="{{ $current->local_column ?? '' }}">
                                <option value="">-- Do Not Map --</option>
                            </select>
                        </div>
                        <div class="col-span-4">
                            <input type="text" name="default_{{ $saasKey }}" value="{{ $current->default_value ?? '' }}" placeholder="e.g. 1 or 'draft'" class="w-full border rounded-md p-2 text-sm" />
                        </div>
                    </div>
                @endforeach
            </form>

            <div class="pt-6 mt-6 border-t flex justify-end">
                <button id="save-btn" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-md font-medium transition-colors">
                    Save Configuration
                </button>
            </div>
        </div>
    </div>

    <script>
        const dbSchema = @json($schema);
        const tableSelect = document.getElementById('table-select');
        const mappingContainer = document.getElementById('mapping-container');
        const saveBtn = document.getElementById('save-btn');

        function renderColumns(tableName) {
            if (!tableName || !dbSchema[tableName]) {
                mappingContainer.style.display = 'none';
                return;
            }

            mappingContainer.style.display = 'block';
            const columns = dbSchema[tableName];

            document.querySelectorAll('.column-select').forEach(select => {
                const preSelected = select.getAttribute('data-selected');
                select.innerHTML = '<option value="">-- Do Not Map --</option>';
                
                columns.forEach(col => {
                    const option = document.createElement('option');
                    option.value = col;
                    option.textContent = col;
                    if (col === preSelected) option.selected = true;
                    select.appendChild(option);
                });
            });
        }

        tableSelect.addEventListener('change', (e) => renderColumns(e.target.value));

        // Trigger on load for existing configurations
        if (tableSelect.value) {
            renderColumns(tableSelect.value);
        }

        saveBtn.addEventListener('click', async () => {
            const table = tableSelect.value;
            if (!table) return alert('Please select a table.');

            const originalText = saveBtn.innerText;
            saveBtn.innerText = 'Saving...';
            saveBtn.disabled = true;

            const mappings = [];
            document.querySelectorAll('.mapping-row').forEach(row => {
                const saasField = row.getAttribute('data-saas-field');
                const localColumn = row.querySelector(`select[name="column_${saasField}"]`).value;
                const defaultValue = row.querySelector(`input[name="default_${saasField}"]`).value;

                mappings.push({
                    saas_field: saasField,
                    local_table: table,
                    local_column: localColumn,
                    default_value: defaultValue
                });
            });

            try {
                const response = await fetch('{{ route("cf-connector.mapper.store") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({ mappings })
                });

                if (response.ok) {
                    alert('Integration configuration saved successfully!');
                } else {
                    alert('Error saving configuration.');
                }
            } catch (err) {
                console.error(err);
                alert('A network error occurred.');
            } finally {
                saveBtn.innerText = originalText;
                saveBtn.disabled = false;
            }
        });
    </script>
</body>
</html>