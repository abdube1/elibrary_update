@foreach($departments->groupBy('group_name') as $groupName => $groupDepartments)
    <optgroup label="{{ $groupName }}">
        @foreach($groupDepartments as $department)
            <option value="{{ $department->name }}" @selected(old('department', $selectedDepartment ?? '') === $department->name)>{{ $department->name }}</option>
        @endforeach
    </optgroup>
@endforeach