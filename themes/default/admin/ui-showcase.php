<div class="flex flex-col gap-6">
    <div class="card">
        <div class="card-header">
            <h3 class="text-base font-semibold m-0">Buttons & Variants</h3>
        </div>
        <div class="card-body flex flex-wrap gap-3">
            <button class="btn btn-primary">Primary Button</button>
            <button class="btn btn-secondary">Secondary Button</button>
            <button class="btn btn-outline">Outline Button</button>
            <button class="btn btn-ghost">Ghost Button</button>
            <button class="btn btn-danger">Danger Button</button>
            <button class="btn btn-primary btn-sm">Small</button>
            <button class="btn btn-primary btn-lg">Large</button>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="text-base font-semibold m-0">Form Controls & Input Groups</h3>
        </div>
        <div class="card-body grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="label">Text Input</label>
                <input type="text" class="input" placeholder="Enter text...">
            </div>
            <div>
                <label class="label">Select Menu</label>
                <select class="select">
                    <option>Option 1</option>
                    <option>Option 2</option>
                </select>
            </div>
            <div>
                <label class="label">Toggle Switch</label>
                <label class="switch">
                    <input type="checkbox" checked>
                    <span class="slider"></span>
                </label>
            </div>
            <div>
                <label class="label">Input Group</label>
                <div class="input-group">
                    <input type="text" class="input" placeholder="Search item...">
                    <button class="btn btn-primary">Search</button>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="text-base font-semibold m-0">Badges & Alerts</h3>
        </div>
        <div class="card-body flex flex-col gap-4">
            <div class="flex gap-2">
                <span class="badge badge-primary">Primary</span>
                <span class="badge badge-success">Success</span>
                <span class="badge badge-warning">Warning</span>
                <span class="badge badge-danger">Danger</span>
                <span class="badge badge-info">Info</span>
            </div>
            <div class="alert alert-success">Operation completed successfully.</div>
            <div class="alert alert-warning">Please review your security preferences.</div>
            <div class="alert alert-danger">An unexpected error occurred.</div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="text-base font-semibold m-0">Accordion Component</h3>
        </div>
        <div class="card-body">
            <div class="accordion">
                <div class="accordion-item open">
                    <div class="accordion-header">
                        <span>Permission Group 1</span>
                        <span>▼</span>
                    </div>
                    <div class="accordion-content">
                        Accordion content paragraph demonstrating dynamic collapsible panels.
                    </div>
                </div>
                <div class="accordion-item">
                    <div class="accordion-header">
                        <span>Permission Group 2</span>
                        <span>▼</span>
                    </div>
                    <div class="accordion-content">
                        Second group permission item content.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
