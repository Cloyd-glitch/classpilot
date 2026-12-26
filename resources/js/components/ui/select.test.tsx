import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { describe, expect, it, vi } from 'vitest';
import { Field } from '@/components/app/form-field';
import { Select } from './select';

describe('Select', () => {
    it('supports labeled native selection and change events', async () => {
        const onChange = vi.fn();
        render(
            <Field label="Timezone" htmlFor="timezone">
                <Select id="timezone" defaultValue="UTC" onChange={onChange}>
                    <option value="UTC">UTC</option>
                    <option value="Asia/Manila">Asia/Manila</option>
                </Select>
            </Field>,
        );

        const select = screen.getByRole('combobox', { name: 'Timezone' });
        await userEvent.selectOptions(select, 'Asia/Manila');

        expect(select).toHaveValue('Asia/Manila');
        expect(onChange).toHaveBeenCalledOnce();
    });

    it('announces validation messages and preserves disabled state', () => {
        render(
            <Field label="Section" htmlFor="section" error="Choose a section.">
                <Select id="section" disabled>
                    <option>Choose a section</option>
                </Select>
            </Field>,
        );

        expect(screen.getByRole('combobox', { name: 'Section' })).toBeDisabled();
        expect(screen.getByRole('alert')).toHaveTextContent('Choose a section.');
    });
});
