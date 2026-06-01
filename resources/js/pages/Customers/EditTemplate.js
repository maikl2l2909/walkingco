import React, {useEffect, useState, useCallback} from 'react';
import {withRouter} from 'react-router-dom';
import {Card, Layout, List, Caption, TextStyle, Page, PageActions, TextField} from "@shopify/polaris";
import CKEditor from 'ckeditor4-react';
import {showMessage} from "../../utils";

/**
 *
 * @param api
 * @param match
 * @returns {*}
 * @constructor
 */
function TemplateList({api, match}) {
  const
    placeholders = [
      {
        term: '{{first_name}}',
        description: 'Customer first name',
      },
      {
        term: '{{last_name}}',
        description: 'Customer last name',
      },
      {
        term: '{{email}}',
        description: 'Customer email',
      },
      {
        term: '{{phone}}',
        description: 'Customer phone',
      },
      {
        term: '{{join_date}}',
        description: 'Customer join date',
      },
      {
        term: '{{member_level}}',
        description: 'Customer member level',
      },
      {
        term: '{{available_points}}',
        description: 'Customer points avail',
      },
      {
        term: '{{pending_points}}',
        description: 'Customer points pending',
      },
      {
        term: '{{points_redeemed}}',
        description: 'Customer total points redeemed,',
      },
      {
        term: '{{current_redeemed}}',
        description: 'Customer current points',
      },
      {
        term: '{{points_remaining}}',
        description: 'Points remaining for the next reward',
      },
      {
        term: '{{point_multiple}}',
        description: 'Points coefficient',
      },
      {
        term: '{{next_certificate_type}}',
        description: 'The next certificate type',
      },
      {
        term: '{{reward_certificates}}',
        description: 'All customers certificates',
      },
      {
        term: '{{last_reward_certificate}}',
        description: 'The last customer certificate',
      },
      {
        term: '{{shipping_level}}',
        description: 'Customers shipping level',
      },
    ],

    [template, setTemplate] = useState({}),
    [subject, setSubject] = useState(''),
    [body, setBody] = useState(''),

    fetchTemplate = () => {
      api.get(`/api/templates/${match.params.id}`, (err, res) => {
        if (!err) {
          setTemplate(res);
          setSubject(res.subject);
          setTimeout(() => setBody(res.body), 1500);
        } else {
          showMessage('Error', 'Template was not found', 'error');
        }
      });
    },

    updateTemplate = () => {
      template.subject = subject;
      template.body = body;
      api.put(`/api/templates/${template.id}`, template, (err, res) => {
        if (!err) {
          showMessage('Success', 'Template was saved', 'success');
        } else {
          showMessage('Error', 'Template was not saved', 'error');
        }
      });
    },

    handleChangeSubject = useCallback((newValue) => {
      setSubject(newValue);
    }, []),

    handleChangeBody = useCallback((e) => {
      setBody(e.editor.getData());
    }, []);

  useEffect(() => {
    fetchTemplate();
  }, []);

  return (
    <Page separator>
      <PageActions
        primaryAction={{
          content: 'Save',
          onAction: updateTemplate
        }}
      />
      <Layout>
        <Layout.Section>
          <Card>
            <Card.Section title="Subject">
              <TextField label="" value={subject} onChange={handleChangeSubject}/>
            </Card.Section>
            <Card.Section title="Email Template">
              <CKEditor
                config={{
                  allowedContent: {
                    $1: {
                      // Use the ability to specify elements as an object.
                      elements: CKEditor.dtd,
                      attributes: true,
                      styles: true,
                      classes: true
                    }
                  },
                  disallowedContent: 'script; *[on*]',
                  protectedSource: [
                    /{{[\s\S]*?}}/g
                  ]
                }}
                data={body}
                onChange={handleChangeBody}
              />
            </Card.Section>
          </Card>
        </Layout.Section>
        <Layout.Section secondary>
          <Card title="Placeholders" sectioned>
            <List>
              {placeholders.map((placeholder, key) =>
                <List.Item key={key}>
                  <TextStyle variation="strong">{placeholder.term}</TextStyle>
                  <Caption>
                    <TextStyle variation="subdued">{placeholder.description}</TextStyle>
                  </Caption>
                </List.Item>
              )}
            </List>
          </Card>
        </Layout.Section>
      </Layout>
    </Page>
  );
}
export default withRouter(TemplateList);