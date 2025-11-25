define('custom:views/lead/record/detail', ['crm:views/lead/record/detail'], function (Dep) {

    return Dep.extend({

        setupActionItems: function () {
            Dep.prototype.setupActionItems.call(this);

            if (!this.getAcl().checkScope('Contact', 'read')) {
                return;
            }

            this.dropdownItemList.push({
                name: 'findContacts',
                label: this.translate('findContacts', 'labels', 'Lead'),
                onClick: () => this.actionFindContacts()
            });
        },

        actionFindContacts: function () {
            if (!this.model || !this.model.id) {
                return;
            }

            const email = this.model.get('emailAddress');

            if (!email) {
                Espo.Ui.warning(this.translate('findContactsNoEmail', 'messages', 'Lead'));

                return;
            }

            Espo.Ui.notifyWait();

            Espo.Ajax.getRequest('Lead/action/findContacts', {id: this.model.id}).then(response => {
                Espo.Ui.notify(false);

                const items = response.items || [];
                const emailValue = response.email || email;

                if (!items.length) {
                    const template = this.translate('findContactsNoMatches', 'messages', 'Lead');

                    Espo.Ui.warning(template.replace('{email}', emailValue));

                    return;
                }

                const names = items
                    .map(item => item.name || item.emailAddress || item.id)
                    .join(', ');

                const message = `${items.length} contact(s) found: ${names}.`;                
                Espo.Ui.success(message);
            }).catch(() => {
                Espo.Ui.notify(false);
                Espo.Ui.error(this.translate('findContactsError', 'messages', 'Lead'));
            });
        },
    });
});

