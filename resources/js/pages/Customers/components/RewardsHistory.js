import React, {useState} from 'react';
import PropTypes from 'prop-types';
import {
    Card,
    DataTable,
    Link,
    Banner,
    Button, ButtonGroup, Modal
} from "@shopify/polaris";
import moment from 'moment';
import {isUserHasPermission, isUserHasRole} from "../../../utils";
import {PERMISSIONS, ROLES} from "../../../constants";
import CertificateHistory from "./CertificateHistory";

const RewardsHistory = ({rewards, onCancel, handlePopup}) => {
    const [active, setStatus] = useState(false);
    const [certificateHistory, setHistory] = useState([]);

    const handleModalChange = () => {
        setStatus(!active);
    };

    const hideEditButton = () => {
        if (isUserHasRole(ROLES.admin)) {
            return false;
        }

        return isUserHasPermission(PERMISSIONS.rewardProgram) && !isUserHasPermission(PERMISSIONS.editCertificates);
    };
    /**
     *
     * @type {function(): []}
     */
    const getRows = () => {
        let rowItems = [];

        rewards.forEach(reward => {
            const {id, details_url, code, amount, status, history, usage_count, created_at} = reward;
            const lastUpdatedAt = moment(created_at).format('MM/DD/YY');
            const expirationData = moment(created_at).add(180, 'day').format('MM/DD/YY');
            let statusValue = status,
              actionValue = '';

            switch (status) {
                case 'active' : {
                    statusValue = usage_count > 0 ? 'redeemed' : 'active';
                }
                    break;
                case 'removed':
                case 'pending_removal' : {
                    statusValue = usage_count > 0 ? 'redeemed' : 'removed'
                }
                    break;
            }

            if (status !== 'removed' && status !== 'pending_removal' && status !== 'pending') {
                actionValue = hideEditButton()
                  ? null
                  : <Button
                        id={id}
                        onClick={() => handlePopup('handleCertificateStatus', {id})}
                        plain
                  >Edit</Button>
            }

            const showBtn = <Button id={id} plain onClick={() => {
                setHistory(history);
                handleModalChange();
            }}>History</Button>;
            const actions = <ButtonGroup>{showBtn} {actionValue}</ButtonGroup>;

            const link = statusValue === 'active' ? <Link url={details_url} external>{code}</Link> : code;
            rowItems.push([
                link,
                `\$${parseFloat(amount).toFixed(2)} off`,
                statusValue,
                lastUpdatedAt,
                expirationData,
                actions
            ]);
        });
        return rowItems;
    };

    /**
     *
     * @type {*[]}
     */
    const rows = getRows();
    const actions = hideEditButton() ? [] : [{content: 'Issue Certificate', onAction: () => handlePopup('issueCertificate')}];

    return (
        <Card title="Rewards History" actions={actions}>
            {rows.length > 0 ?
                <Card.Section>
                    <DataTable
                        showTotalsInFooter
                        columnContentTypes={['text', 'text', 'text', 'text', 'text', 'text']}
                        headings={[
                            'Code',
                            'Amount',
                            'Status',
                            'Created',
                            'Expiration date',
                            'Actions'
                        ]}
                        rows={rows}
                    />
                </Card.Section>
                :
                <div className="empty-history">
                    <Banner title="Rewards history is empty" status="info"/>
                </div>
            }

            <Modal
              open={active}
              onClose={handleModalChange}
              title="History of certificate changes"
              secondaryActions={[
                  {
                      content: 'Cancel',
                      onAction: handleModalChange,
                  },
              ]}
            >
                <Modal.Section>
                    <div className="edit-customer-info">
                        <CertificateHistory history={certificateHistory} />
                    </div>
                </Modal.Section>
            </Modal>
        </Card>
    );
};

RewardsHistory.propTypes = {
  rewards: PropTypes.any.isRequired,
  onCancel: PropTypes.func.isRequired,
  handlePopup: PropTypes.func.isRequired,
};
RewardsHistory.defaultProps = {
  rewards: [],
  onCancel: () => {}
};

export default RewardsHistory;
